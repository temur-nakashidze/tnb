<?php

namespace App\Queries\Reports;

use App\DTOs\Money;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\ServiceConsumption;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Support\LocalTime;
use Carbon\Carbon;

class PurchasingReportQuery
{
    /**
     * @return array{
     *   purchase_costs: array<int,array>,
     *   supplier_balances: array<int,array>,
     *   inventory: array<int,array>,
     *   service_margins: array<int,array>,
     *   other_expenses: array<int,array>,
     *   period_label: string
     * }
     */
    public function purchasingReport(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $timezone = LocalTime::timezone();

        $purchaseCosts = $this->purchaseCosts($dateFrom, $dateTo, $timezone);
        $supplierBalances = $this->supplierBalances($dateFrom, $dateTo, $timezone);
        $inventory = $this->inventory();
        $serviceMargins = $this->serviceMargins($dateFrom, $dateTo, $timezone);
        $otherExpenses = $this->otherExpenses($dateFrom, $dateTo, $timezone);

        return [
            'purchase_costs' => $purchaseCosts,
            'supplier_balances' => $supplierBalances,
            'inventory' => $inventory,
            'service_margins' => $serviceMargins,
            'other_expenses' => $otherExpenses,
            'period_label' => $this->periodLabel($dateFrom, $dateTo),
        ];
    }

    /**
     * Purchase costs grouped by product within the period.
     */
    private function purchaseCosts(?string $dateFrom, ?string $dateTo, string $timezone): array
    {
        $query = PurchaseItem::query()
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->join('products', 'purchase_items.product_id', '=', 'products.id')
            ->select('products.name as product_name', 'purchase_items.quantity', 'purchase_items.line_cost', 'purchases.purchased_on');

        if ($dateFrom) {
            $query->where('purchases.purchased_on', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $query->where('purchases.purchased_on', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }

        $rows = [];
        foreach ($query->get() as $row) {
            $name = $row->product_name;
            if (! isset($rows[$name])) {
                $rows[$name] = [
                    'product' => $name,
                    'quantity' => '0.000',
                    'cost' => Money::zero(),
                ];
            }
            $rows[$name]['quantity'] = bcadd($rows[$name]['quantity'], bcadd((string) $row->quantity, '0', 3), 3);
            $rows[$name]['cost'] = $rows[$name]['cost']->add($row->line_cost);
        }

        foreach ($rows as &$row) {
            $row['cost'] = $row['cost']->amount();
        }
        unset($row);

        return array_values($rows);
    }

    /**
     * Supplier balances (total − payments) and due dates.
     */
    private function supplierBalances(?string $dateFrom, ?string $dateTo, string $timezone): array
    {
        $query = Purchase::query()->with('supplier', 'payments');

        if ($dateFrom) {
            $query->where('purchased_on', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $query->where('purchased_on', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }

        $today = Carbon::now($timezone)->format('Y-m-d');
        $rows = [];

        foreach ($query->get() as $purchase) {
            $paymentsTotal = Money::zero();
            foreach ($purchase->payments as $payment) {
                $paymentsTotal = $paymentsTotal->add($payment->amount);
            }
            $balance = $purchase->total_cost->subtract($paymentsTotal);
            if (! $balance->isPositive()) {
                continue;
            }

            $dueOn = $purchase->due_on ? $purchase->due_on->format('Y-m-d') : null;
            $status = $dueOn && $dueOn < $today ? 'overdue' : 'upcoming';

            $rows[] = [
                'supplier' => $purchase->supplier->name,
                'invoice_ref' => $purchase->invoice_ref,
                'total_cost' => $purchase->total_cost->amount(),
                'paid' => $paymentsTotal->amount(),
                'balance' => $balance->amount(),
                'due_on' => $dueOn,
                'status' => $status,
            ];
        }

        usort($rows, function (array $a, array $b) {
            if ($a['status'] === $b['status']) {
                return 0;
            }

            return $a['status'] === 'overdue' ? -1 : 1;
        });

        return $rows;
    }

    /**
     * Current stock per product (sum of stock movements).
     */
    private function inventory(): array
    {
        $rows = [];
        $products = Product::query()->where('is_active', true)->get();
        $movementsByProduct = StockMovement::query()
            ->whereIn('product_id', $products->modelKeys())
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->groupBy('product_id');

        foreach ($products as $product) {
            $balance = '0.000';
            foreach ($movementsByProduct->get($product->id, []) as $movement) {
                $balance = bcadd($balance, bcadd((string) $movement->quantity, '0', 3), 3);
            }

            $minStock = bcadd((string) $product->min_stock, '0', 3);
            $isLow = bccomp($balance, $minStock, 3) < 0;
            $isNegative = bccomp($balance, '0', 3) < 0;

            $rows[] = [
                'product' => $product->name,
                'unit' => $product->unit === 'custom' ? ($product->custom_unit ?: 'custom') : $product->unit,
                'quantity' => bcadd($balance, '0.000', 3),
                'min_stock' => bcadd($minStock, '0.000', 3),
                'low' => $isLow,
                'negative' => $isNegative,
            ];
        }

        usort($rows, function (array $a, array $b) {
            if ($a['negative'] === $b['negative']) {
                return 0;
            }

            return $a['negative'] ? -1 : 1;
        });

        return $rows;
    }

    /**
     * Material cost per completed service (stock cost allocations), with margin estimate.
     */
    private function serviceMargins(?string $dateFrom, ?string $dateTo, string $timezone): array
    {
        $query = ServiceConsumption::query()
            ->join('appointment_services', 'service_consumptions.appointment_service_id', '=', 'appointment_services.id')
            ->join('appointments', 'appointment_services.appointment_id', '=', 'appointments.id')
            ->join('products', 'service_consumptions.product_id', '=', 'products.id')
            ->whereNotNull('service_consumptions.cost_total')
            ->select(
                'appointments.id as appointment_id',
                'appointment_services.name_snapshot as service_name',
                'products.name as product_name',
                'service_consumptions.quantity as consumed_quantity',
                'service_consumptions.unit as consumed_unit',
                'service_consumptions.cost_total as material_cost',
                'service_consumptions.cost_incomplete as cost_incomplete',
                'appointment_services.agreed_price as service_charge',
                'appointments.starts_at as appointment_date'
            );

        if ($dateFrom) {
            $query->where('appointments.starts_at', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $query->where('appointments.starts_at', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }

        $rows = [];
        foreach ($query->get() as $row) {
            $materialCost = Money::fromMinorUnits((int) $row->material_cost);
            $serviceCharge = Money::fromMinorUnits((int) ($row->service_charge ?? 0));
            $margin = $serviceCharge->subtract($materialCost);
            $costIncomplete = (bool) $row->cost_incomplete;

            $rows[] = [
                'service' => $row->service_name,
                'product' => $row->product_name,
                'consumed_quantity' => rtrim(rtrim(bcadd((string) $row->consumed_quantity, '0', 3), '0'), '.') ?: '0.000',
                'consumed_unit' => $row->consumed_unit,
                'material_cost' => $materialCost->amount(),
                'service_charge' => $serviceCharge->amount(),
                'margin' => $margin->amount(),
                'cost_incomplete' => $costIncomplete,
                'date' => $row->appointment_date ? Carbon::parse($row->appointment_date)->format('d M Y H:i') : '',
            ];
        }

        usort($rows, function (array $a, array $b) {
            return strcmp($b['date'], $a['date']);
        });

        return $rows;
    }

    /**
     * Other expenses grouped by category within the period.
     */
    private function otherExpenses(?string $dateFrom, ?string $dateTo, string $timezone): array
    {
        $query = Expense::query()
            ->join('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->select('expense_categories.name as category_name', 'expenses.description', 'expenses.amount', 'expenses.incurred_on');

        if ($dateFrom) {
            $query->where('expenses.incurred_on', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $query->where('expenses.incurred_on', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }

        $byCategory = [];
        foreach ($query->get() as $row) {
            $category = $row->category_name;
            if (! isset($byCategory[$category])) {
                $byCategory[$category] = [
                    'category' => $category,
                    'amount' => Money::zero(),
                ];
            }
            $byCategory[$category]['amount'] = $byCategory[$category]['amount']->add($row->amount);
        }

        foreach ($byCategory as &$row) {
            $row['amount'] = $row['amount']->amount();
        }
        unset($row);

        return array_values($byCategory);
    }

    private function periodLabel(?string $dateFrom, ?string $dateTo): string
    {
        if ($dateFrom === null && $dateTo === null) {
            return __('reports.all_time');
        }
        if ($dateFrom && $dateTo && $dateFrom === $dateTo) {
            return $dateFrom;
        }
        $parts = [];
        if ($dateFrom) {
            $parts[] = $dateFrom;
        }
        if ($dateTo) {
            $parts[] = $dateTo;
        }

        return implode(' – ', $parts);
    }
}
