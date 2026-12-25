<?php

namespace App\Queries\Reports;

use App\DTOs\Money;
use App\Models\Appointment;
use App\Models\Product;
use App\Models\Purchase;
use App\Queries\Inventory\StockQuery;
use App\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardQuery
{
    public const PERIOD_TODAY = 'today';

    public const PERIOD_WEEK = 'week';

    public const PERIOD_MONTH = 'month';

    public const PERIOD_CUSTOM = 'custom';

    /**
     * @return array{
     *   service_charges: string,
     *   tips: string,
     *   client_debt: string,
     *   supplier_debt: string,
     *   appointment_count: int,
     *   period_label: string,
     *   upcoming_appointments: Collection<int,array>,
     *   low_stock: Collection<int,array>,
     *   upcoming_supplier_payments: Collection<int,array>,
     *   recent_transactions: Collection<int,array>,
     *   has_overdue_supplier_payment: bool,
     *   has_negative_or_low_stock: bool
     * }
     */
    public function dashboard(?string $period = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $timezone = LocalTime::timezone();
        $now = Carbon::now($timezone);

        [$start, $end, $periodLabel] = $this->periodBounds($period, $dateFrom, $dateTo, $now, $timezone);

        $debtQuery = app(DebtsQuery::class);
        $appointments = Appointment::query()
            ->with(['client', 'allocations.refunds', 'creditMovements'])
            ->get();

        // Right-now values
        $clientDebt = $debtQuery->totalAppointmentDebt($appointments);

        $supplierDebt = Money::zero();
        $upcomingSupplierPayments = new Collection;
        $hasOverdueSupplierPayment = false;
        $todayDate = $now->format('Y-m-d');
        foreach (Purchase::query()->with('supplier', 'payments')->get() as $purchase) {
            $paymentsTotal = Money::zero();
            foreach ($purchase->payments as $payment) {
                $paymentsTotal = $paymentsTotal->add($payment->amount);
            }
            $payable = $purchase->total_cost->subtract($paymentsTotal);
            if ($payable->compareTo(Money::zero()) <= 0) {
                continue;
            }
            $supplierDebt = $supplierDebt->add($payable);
            $dueOn = $purchase->due_on?->format('Y-m-d');
            if ($dueOn === null) {
                continue;
            }
            $status = $dueOn < $todayDate ? 'overdue' : 'upcoming';
            if ($status === 'overdue') {
                $hasOverdueSupplierPayment = true;
            }
            $upcomingSupplierPayments->push([
                'supplier' => $purchase->supplier->name,
                'invoice_ref' => $purchase->invoice_ref,
                'due_on' => $dueOn,
                'payable' => $payable->amount(),
                'status' => $status,
            ]);
        }

        $upcomingSupplierPayments = $upcomingSupplierPayments->sortBy('due_on')->values();

        // Period-dependent values
        $serviceCharges = Money::zero();
        $tips = Money::zero();
        $appointmentCount = 0;
        $recentTransactions = new Collection;

        foreach ($appointments as $appointment) {
            $appointmentStartsAt = $appointment->starts_at;
            $inPeriod = $this->inPeriod($appointmentStartsAt, $start, $end);

            if ($inPeriod) {
                $appointmentCount++;
            }

            foreach ($appointment->allocations as $allocation) {
                if ($allocation->kind !== 'charge' && $allocation->kind !== 'tip') {
                    continue;
                }
                if (! $inPeriod) {
                    continue;
                }
                $amount = $allocation->amount;
                if ($allocation->kind === 'charge') {
                    $serviceCharges = $serviceCharges->add($amount);
                } else {
                    $tips = $tips->add($amount);
                }
            }
        }

        // Upcoming appointments (right now)
        $upcomingAppointments = new Collection;
        foreach (Appointment::query()->with('client')->where('starts_at', '>=', $now->format('Y-m-d H:i:s'))->orderBy('starts_at')->limit(10)->get() as $appointment) {
            $upcomingAppointments->push([
                'id' => $appointment->id,
                'starts_at' => $appointment->starts_at,
                'client' => $appointment->client->name,
                'final_charge' => $appointment->final_charge->amount(),
                'status' => $appointment->status,
            ]);
        }

        // Low stock (right now)
        $lowStock = new Collection;
        $hasNegativeOrLowStock = false;
        $products = Product::query()->where('is_active', true)->get();
        $stockQuantities = app(StockQuery::class)->quantities($products->modelKeys());

        foreach ($products as $product) {
            $balance = $stockQuantities[$product->id];
            $minStock = bcadd((string) $product->min_stock, '0', 3);
            $isLow = bccomp($balance, $minStock, 3) < 0;
            $isNegative = bccomp($balance, '0', 3) < 0;
            if ($isLow || $isNegative) {
                $hasNegativeOrLowStock = true;
                $lowStock->push([
                    'id' => $product->id,
                    'name' => $product->name,
                    'unit' => $product->unit === 'custom' ? ($product->custom_unit ?: 'custom') : $product->unit,
                    'balance' => rtrim(rtrim($balance, '0'), '.') ?: '0',
                    'min_stock' => rtrim(rtrim($minStock, '0'), '.') ?: '0',
                    'negative' => $isNegative,
                ]);
            }
        }
        $lowStock = $lowStock->sortBy('name')->values();

        // Recent transactions (period-dependent)
        $recentTransactions = app(FinanceTransactionListQuery::class)->transactions(
            $start?->format('Y-m-d'),
            $end?->format('Y-m-d'),
            '',
        )->take(10);

        return [
            'service_charges' => $serviceCharges->amount(),
            'tips' => $tips->amount(),
            'client_debt' => Money::of($clientDebt)->amount(),
            'supplier_debt' => $supplierDebt->amount(),
            'appointment_count' => $appointmentCount,
            'period_label' => $periodLabel,
            'upcoming_appointments' => $upcomingAppointments,
            'low_stock' => $lowStock,
            'upcoming_supplier_payments' => $upcomingSupplierPayments,
            'recent_transactions' => $recentTransactions,
            'has_overdue_supplier_payment' => $hasOverdueSupplierPayment,
            'has_negative_or_low_stock' => $hasNegativeOrLowStock,
        ];
    }

    private function periodBounds(?string $period, ?string $dateFrom, ?string $dateTo, Carbon $now, string $timezone): array
    {
        $period = $period ?? self::PERIOD_TODAY;

        switch ($period) {
            case self::PERIOD_WEEK:
                $start = clone $now;
                $start = $start->startOfWeek(Carbon::MONDAY)->startOfDay();
                $end = clone $start;
                $end->endOfWeek(Carbon::SUNDAY)->endOfDay();
                $label = 'This week';
                break;
            case self::PERIOD_MONTH:
                $start = clone $now;
                $start = $start->startOfMonth()->startOfDay();
                $end = clone $start;
                $end->endOfMonth()->endOfDay();
                $label = 'This month';
                break;
            case self::PERIOD_CUSTOM:
                $start = $dateFrom !== null ? Carbon::parse($dateFrom, $timezone)->startOfDay() : $now->copy()->startOfDay();
                $end = $dateTo !== null ? Carbon::parse($dateTo, $timezone)->endOfDay() : $now->copy()->endOfDay();
                $label = 'Custom range';
                break;
            case self::PERIOD_TODAY:
            default:
                $start = clone $now;
                $start = $start->startOfDay();
                $end = clone $start;
                $end->endOfDay();
                $label = 'Today';
                break;
        }

        return [$start, $end, $label];
    }

    private function inPeriod($dateTime, ?Carbon $start, ?Carbon $end): bool
    {
        if ($start === null || $end === null) {
            return true;
        }
        $dt = Carbon::parse($dateTime);

        return $dt >= $start && $dt <= $end;
    }
}
