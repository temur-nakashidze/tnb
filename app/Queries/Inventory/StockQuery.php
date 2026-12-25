<?php

namespace App\Queries\Inventory;

use App\Models\Product;
use App\Models\StockMovement;

class StockQuery
{
    public function currentQuantity(Product $product): string
    {
        return $this->quantityForProduct($product->id);
    }

    public function quantityForProduct(int $productId): string
    {
        return $this->quantities([$productId])[$productId];
    }

    /**
     * @param  array<int>  $productIds
     * @return array<int, string>
     */
    public function quantities(array $productIds): array
    {
        $quantities = array_fill_keys($productIds, '0');

        if ($productIds === []) {
            return $quantities;
        }

        foreach (StockMovement::query()
            ->whereIn('product_id', $productIds)
            ->get(['product_id', 'quantity']) as $movement) {
            $quantities[$movement->product_id] = bcadd(
                $quantities[$movement->product_id],
                (string) $movement->quantity,
                3,
            );
        }

        foreach ($quantities as $productId => $quantity) {
            $quantities[$productId] = rtrim(rtrim($quantity, '0'), '.') ?: '0';
        }

        return $quantities;
    }

    /**
     * @param  iterable<Product>  $products
     * @return array<int, array{quantity: string, negative: bool, low: bool}>
     */
    public function quantitiesAndFlags(iterable $products): array
    {
        $products = collect($products);
        $quantities = $this->quantities($products->map(fn (Product $product): int => $product->id)->all());
        $result = [];

        foreach ($products as $product) {
            $quantity = $quantities[$product->id];
            $minimum = (string) ($product->min_stock ?? '0');
            $result[$product->id] = [
                'quantity' => $quantity,
                'negative' => bccomp($quantity, '0', 3) < 0,
                'low' => bccomp($minimum, '0', 3) > 0 && bccomp($quantity, $minimum, 3) <= 0,
            ];
        }

        return $result;
    }

    public function quantityAndFlags(Product $product): array
    {
        return $this->quantitiesAndFlags([$product])[$product->id];
    }
}
