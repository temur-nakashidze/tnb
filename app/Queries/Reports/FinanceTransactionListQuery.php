<?php

namespace App\Queries\Reports;

use App\Models\ClientCreditMovement;
use App\Models\ClientPayment;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\Refund;
use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class FinanceTransactionListQuery
{
    public function transactions(?string $start = null, ?string $end = null, ?string $type = null): Collection
    {
        $rows = new Collection;

        $startDate = $start !== null ? Carbon::parse($start)->startOfDay() : null;
        $endDate = $end !== null ? Carbon::parse($end)->endOfDay() : null;

        $typeFilter = $type !== null && $type !== '' ? explode(',', $type) : [];

        // Client payments (receipts)
        $payments = ClientPayment::query()->with('client', 'allocations');
        if ($startDate) {
            $payments->where('received_at', '>=', $startDate);
        }
        if ($endDate) {
            $payments->where('received_at', '<=', $endDate);
        }
        if (empty($typeFilter) || in_array('payment', $typeFilter) || in_array('charge', $typeFilter) || in_array('tip', $typeFilter)) {
            foreach ($payments->get() as $payment) {
                foreach ($payment->allocations as $allocation) {
                    if ($typeFilter && ! in_array($allocation->kind, $typeFilter) && ! in_array('payment', $typeFilter)) {
                        continue;
                    }
                    $rows->push([
                        'date' => $payment->received_at,
                        'kind' => $allocation->kind,
                        'type' => 'payment',
                        'typeLabel' => $allocation->kind === 'charge' ? __('payments.charge') : __('payments.tip'),
                        'amount' => $allocation->amount,
                        'currency' => $payment->currency,
                        'description' => $payment->note ?: __("payments.{$allocation->kind}"),
                        'reference' => $payment->client->name,
                        'url' => route('appointments.show', $allocation->appointment_id),
                    ]);
                }
                if ($payment->allocations->isEmpty() && $payment->amount > 0) {
                    if (empty($typeFilter) || in_array('payment', $typeFilter)) {
                        $rows->push([
                            'date' => $payment->received_at,
                            'kind' => 'payment',
                            'type' => 'payment',
                            'typeLabel' => __('payments.charge'),
                            'amount' => $payment->amount,
                            'currency' => $payment->currency,
                            'description' => $payment->note ?: 'Client payment',
                            'reference' => $payment->client->name,
                            'url' => null,
                        ]);
                    }
                }
            }
        }

        // Credit movements (deposit/applied/refund)
        $credit = ClientCreditMovement::query()->with('client');
        if ($startDate) {
            $credit->where('occurred_at', '>=', $startDate);
        }
        if ($endDate) {
            $credit->where('occurred_at', '<=', $endDate);
        }
        if (empty($typeFilter) || in_array('credit', $typeFilter) || in_array('deposit', $typeFilter)) {
            foreach ($credit->get() as $movement) {
                if (in_array($movement->type, ['applied', 'refund'])) {
                    continue;
                }
                if ($typeFilter && ! in_array($movement->type, $typeFilter)) {
                    continue;
                }
                $rows->push([
                    'date' => $movement->occurred_at,
                    'kind' => $movement->type,
                    'type' => 'credit',
                    'typeLabel' => $movement->type === 'deposit' ? __('credits.deposit') : __('refunds.refund'),
                    'amount' => ltrim(bcadd((string) $movement->amount, '0', 2), '-'),
                    'currency' => 'EUR',
                    'description' => $movement->note ?: __("credits.{$movement->type}"),
                    'reference' => $movement->client->name,
                    'url' => $movement->refund_id ? null : null,
                ]);
            }
        }

        // Refunds (payment refunds)
        $refunds = Refund::query()->with('client');
        if ($startDate) {
            $refunds->where('refunded_at', '>=', $startDate);
        }
        if ($endDate) {
            $refunds->where('refunded_at', '<=', $endDate);
        }
        if (empty($typeFilter) || in_array('refund', $typeFilter)) {
            foreach ($refunds->get() as $refund) {
                $rows->push([
                    'date' => $refund->refunded_at,
                    'kind' => $refund->source,
                    'type' => 'refund',
                    'typeLabel' => __('refunds.refund'),
                    'amount' => ltrim(bcadd((string) $refund->amount, '0', 2), '-'),
                    'currency' => $refund->currency,
                    'description' => $refund->reason ?: __('refunds.refund'),
                    'reference' => $refund->client->name,
                    'url' => null,
                ]);
            }
        }

        // Supplier payments (cash out)
        $supplierPayments = SupplierPayment::query()->with('supplier');
        if ($startDate) {
            $supplierPayments->where('paid_on', '>=', $startDate);
        }
        if ($endDate) {
            $supplierPayments->where('paid_on', '<=', $endDate);
        }
        if (empty($typeFilter) || in_array('supplier_payment', $typeFilter)) {
            foreach ($supplierPayments->get() as $sp) {
                $rows->push([
                    'date' => $sp->paid_on,
                    'kind' => 'supplier_payment',
                    'type' => 'supplier_payment',
                    'typeLabel' => __('payments.supplier_payment'),
                    'amount' => ltrim(bcadd((string) $sp->amount, '0', 2), '-'),
                    'currency' => $sp->currency,
                    'description' => $sp->note ?: 'Supplier payment',
                    'reference' => $sp->supplier->name,
                    'url' => null,
                ]);
            }
        }

        // Purchases (cash out)
        $purchases = Purchase::query()->with('supplier');
        if ($startDate) {
            $purchases->where('purchased_on', '>=', $startDate);
        }
        if ($endDate) {
            $purchases->where('purchased_on', '<=', $endDate);
        }
        if (empty($typeFilter) || in_array('purchase', $typeFilter)) {
            foreach ($purchases->get() as $purchase) {
                $rows->push([
                    'date' => $purchase->purchased_on,
                    'kind' => 'purchase',
                    'type' => 'purchase',
                    'typeLabel' => __('payments.purchase'),
                    'amount' => ltrim(bcadd((string) $purchase->total_cost, '0', 2), '-'),
                    'currency' => $purchase->currency,
                    'description' => $purchase->invoice_ref ?: __('purchases.title'),
                    'reference' => $purchase->supplier->name,
                    'url' => route('purchases.index'),
                ]);
            }
        }

        // Expenses (cash out)
        $expenses = Expense::query()->with('expenseCategory');
        if ($startDate) {
            $expenses->where('incurred_on', '>=', $startDate);
        }
        if ($endDate) {
            $expenses->where('incurred_on', '<=', $endDate);
        }
        if (empty($typeFilter) || in_array('expense', $typeFilter)) {
            foreach ($expenses->get() as $expense) {
                $rows->push([
                    'date' => $expense->incurred_on,
                    'kind' => 'expense',
                    'type' => 'expense',
                    'typeLabel' => __('payments.expense'),
                    'amount' => ltrim(bcadd((string) $expense->amount, '0', 2), '-'),
                    'currency' => $expense->currency,
                    'description' => $expense->description,
                    'reference' => $expense->expenseCategory->name,
                    'url' => null,
                ]);
            }
        }

        return $rows->sortByDesc('date')->values();
    }
}
