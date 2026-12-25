<?php

namespace App\Queries\Purchases;

use App\DTOs\Money;
use App\Models\Purchase;
use App\Models\Supplier;

class SupplierPayableQuery
{
    public function purchasePayable(Purchase $purchase): string
    {
        $paid = Money::zero();

        foreach ($purchase->payments as $payment) {
            $paid = $paid->add($payment->amount);
        }

        return $purchase->total_cost->subtract($paid)->amount();
    }

    public function purchaseStatus(Purchase $purchase): string
    {
        $payable = $this->purchasePayable($purchase);

        if (Money::of($payable)->isZero()) {
            return 'paid';
        }

        if (
            $purchase->due_on
            && $purchase->due_on->startOfDay()->lt(now()->startOfDay())
        ) {
            return 'overdue';
        }

        return Money::of($payable)->equals($purchase->total_cost)
            ? 'unpaid'
            : 'partial';
    }

    public function supplierPayable(Supplier $supplier): string
    {
        $total = Money::zero();

        foreach ($supplier->purchases as $purchase) {
            $purchase->loadMissing('payments');
            $total = $total->add(Money::of($this->purchasePayable($purchase)));
        }

        return $total->amount();
    }
}
