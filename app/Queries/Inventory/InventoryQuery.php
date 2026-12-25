<?php

namespace App\Queries\Inventory;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseItem;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Collection;

class InventoryQuery
{
    public function __construct(
        private readonly StockQuery $stockQuery,
    ) {}

    public function overview(): array
    {
        $products = Product::query()->get();
        $active = 0;
        $low = 0;
        $negative = 0;

        $stockByProduct = $this->stockQuery->quantitiesAndFlags($products);

        foreach ($products as $product) {
            $stock = $stockByProduct[$product->id];
            $active += $product->is_active ? 1 : 0;
            $low += $stock['low'] ? 1 : 0;
            $negative += $stock['negative'] ? 1 : 0;
        }

        $stockValue = '0';
        foreach (StockCostLayer::query()->with('allocations')->get() as $layer) {
            $allocated = '0';
            foreach ($layer->allocations as $allocation) {
                $allocated = bcadd($allocated, (string) $allocation->quantity, 3);
            }

            $remaining = bcsub((string) $layer->received_quantity, $allocated, 3);
            if (bccomp($remaining, '0', 3) > 0) {
                $stockValue = bcadd(
                    $stockValue,
                    bcmul($remaining, (string) $layer->unit_cost, 6),
                    6,
                );
            }
        }

        return [
            'active' => $active,
            'low' => $low,
            'negative' => $negative,
            'stock_value' => rtrim(rtrim($stockValue, '0'), '.') ?: '0',
        ];
    }

    /** @return Collection<int, Product> */
    public function products(?string $search = null): Collection
    {
        $query = Product::query()->with('category')->orderBy('name');

        if ($search !== null && $search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $products = $query->get();
        $stockByProduct = $this->stockQuery->quantitiesAndFlags($products);

        foreach ($products as $product) {
            $stock = $stockByProduct[$product->id];
            $product->setAttribute('current_quantity', $stock['quantity']);
            $product->setAttribute('stock_negative', $stock['negative']);
            $product->setAttribute('stock_low', $stock['low']);
        }

        return $products;
    }

    /** @return Collection<int, ProductCategory> */
    public function categories(): Collection
    {
        return ProductCategory::query()->orderBy('name')->get();
    }

    /** @return array<int, array{id: int, name: string, unit: string}> */
    public function activeProductOptions(): array
    {
        return Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'unit' => $product->unit === 'custom' ? ($product->custom_unit ?: 'custom') : $product->unit,
            ])
            ->all();
    }

    public function findProduct(int $productId): Product
    {
        return Product::query()->findOrFail($productId);
    }

    public function findCategory(int $categoryId): ProductCategory
    {
        return ProductCategory::query()->findOrFail($categoryId);
    }

    /** @return Collection<int, PurchaseItem> */
    public function purchaseItems(Product $product): Collection
    {
        return PurchaseItem::query()
            ->where('product_id', $product->id)
            ->with('purchase.supplier')
            ->latest()
            ->get();
    }

    public function ledger(Product $product): array
    {
        $balance = '0';
        $rows = [];

        foreach (
            StockMovement::query()
                ->where('product_id', $product->id)
                ->orderBy('occurred_at')
                ->orderBy('id')
                ->get() as $movement
        ) {
            $balance = bcadd($balance, (string) $movement->quantity, 3);
            $rows[] = [
                'movement' => $movement,
                'balance' => rtrim(rtrim($balance, '0'), '.') ?: '0',
            ];
        }

        return $rows;
    }

    public function estimatedUnitCost(Product $product): string
    {
        $remainingQuantity = '0';
        $totalValue = '0';

        foreach (
            StockCostLayer::query()
                ->where('product_id', $product->id)
                ->with('allocations')
                ->get() as $layer
        ) {
            $allocated = '0';
            foreach ($layer->allocations as $allocation) {
                $allocated = bcadd($allocated, (string) $allocation->quantity, 3);
            }

            $remaining = bcsub((string) $layer->received_quantity, $allocated, 3);
            if (bccomp($remaining, '0', 3) > 0) {
                $remainingQuantity = bcadd($remainingQuantity, $remaining, 3);
                $totalValue = bcadd(
                    $totalValue,
                    bcmul($remaining, (string) $layer->unit_cost, 6),
                    6,
                );
            }
        }

        if (bccomp($remainingQuantity, '0', 3) === 0) {
            return '0';
        }

        return rtrim(rtrim(bcdiv($totalValue, $remainingQuantity, 6), '0'), '.') ?: '0';
    }

    /** @return array<int, array{id: int, received_at: string, quantity: string, unit_cost: string}> */
    public function availableCostLayers(int $productId): array
    {
        return StockCostLayer::query()
            ->where('product_id', $productId)
            ->with('allocations')
            ->orderBy('received_at')
            ->orderBy('id')
            ->get()
            ->map(function (StockCostLayer $layer): ?array {
                $allocated = '0';
                foreach ($layer->allocations as $allocation) {
                    $allocated = bcadd($allocated, (string) $allocation->quantity, 3);
                }

                $remaining = bcsub((string) $layer->received_quantity, $allocated, 3);
                if (bccomp($remaining, '0', 3) <= 0) {
                    return null;
                }

                return [
                    'id' => $layer->id,
                    'received_at' => $layer->received_at->format('d M Y H:i'),
                    'quantity' => rtrim(rtrim($remaining, '0'), '.') ?: '0',
                    'unit_cost' => $layer->unit_cost->amount(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
