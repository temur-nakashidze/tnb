<?php

namespace App\Queries\Purchases;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PurchaseIndexQuery
{
    public function __construct(private readonly SupplierPayableQuery $payableQuery) {}

    public function purchases(): LengthAwarePaginator
    {
        return Purchase::query()
            ->with(['supplier', 'items.product', 'payments'])
            ->latest('purchased_on')
            ->latest('id')
            ->paginate(15)
            ->through(function (Purchase $purchase): Purchase {
                $purchase->setAttribute('purchase_payable', $this->payableQuery->purchasePayable($purchase));
                $purchase->setAttribute('purchase_status', $this->payableQuery->purchaseStatus($purchase));

                return $purchase;
            });
    }

    public function purchaseCount(): int
    {
        return Purchase::query()->count();
    }

    public function totalPurchaseCost(): string
    {
        $total = '0.00';

        foreach (Purchase::query()->get(['total_cost']) as $purchase) {
            $total = bcadd($total, (string) $purchase->total_cost, 2);
        }

        return rtrim(rtrim($total, '0'), '.') ?: '0';
    }

    /** @return Collection<int, Supplier> */
    public function activeSuppliers(): Collection
    {
        return Supplier::query()->where('is_active', true)->orderBy('name')->get();
    }

    /** @return Collection<int, Product> */
    public function activeProducts(): Collection
    {
        return Product::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function purchaseDetail(int $purchaseId): ?Purchase
    {
        return Purchase::query()
            ->with(['supplier', 'items.product', 'payments'])
            ->find($purchaseId);
    }

    public function purchaseWithPayments(int $purchaseId): Purchase
    {
        return Purchase::query()->with('payments')->findOrFail($purchaseId);
    }
}
