<?php

namespace App\Queries\Purchases;

use App\Models\Purchase;
use App\Models\Supplier;

class SupplierPayableQuery
{
    public function purchasePayable(Purchase $purchase): string
    {
        $paid = '0';

        foreach ($purchase->payments as $payment) {
            $paid = bcadd($paid, (string) $payment->amount, 2);
        }

        return bcsub((string) $purchase->total_cost, $paid, 2);
    }

    public function purchaseStatus(Purchase $purchase): string
    {
        $payable = $this->purchasePayable($purchase);

        if (bccomp($payable, '0', 2) === 0) {
            return 'paid';
        }

        if (
            $purchase->due_on
            && $purchase->due_on->startOfDay()->lt(now()->startOfDay())
        ) {
            return 'overdue';
        }

        return bccomp($payable, (string) $purchase->total_cost, 2) === 0
            ? 'unpaid'
            : 'partial';
    }

    public function supplierPayable(Supplier $supplier): string
    {
        $total = '0';

        foreach ($supplier->purchases as $purchase) {
            $purchase->loadMissing('payments');
            $total = bcadd($total, $this->purchasePayable($purchase), 2);
        }

        return $total;
    }
}
