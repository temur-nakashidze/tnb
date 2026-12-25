<?php

namespace App\Queries\Services;

use App\Models\Service;
use App\Models\StockCostLayer;

class ServiceMaterialCostQuery
{
    public function estimate(Service $service): array
    {
        $total = '0';
        $unknown = false;
        $rows = [];

        foreach ($service->materials()->with('product')->get() as $material) {
            $quantity = (string) $material->default_quantity;
            $unitCost = $this->estimatedUnitCost($material->product_id);

            if ($unitCost === null) {
                $unknown = true;
                $cost = null;
            } else {
                $cost = bcmul($quantity, $unitCost, 6);
                $cost = rtrim(rtrim($cost, '0'), '.') ?: '0';
                $total = bcadd($total, $cost, 6);
            }

            $rows[] = [
                'material' => $material,
                'unit_cost' => $unitCost,
                'cost' => $cost,
            ];
        }

        return [
            'rows' => $rows,
            'total' => rtrim(rtrim($total, '0'), '.') ?: '0',
            'unknown' => $unknown,
        ];
    }

    private function estimatedUnitCost(int $productId): ?string
    {
        $remainingQuantity = '0';
        $totalValue = '0';

        foreach (
            StockCostLayer::query()
                ->where('product_id', $productId)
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
            return null;
        }

        return rtrim(rtrim(bcdiv($totalValue, $remainingQuantity, 6), '0'), '.') ?: '0';
    }
}
