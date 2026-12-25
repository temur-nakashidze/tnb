<?php

namespace App\Actions\Inventory;

use App\Models\Product;
use App\Models\StockCostAllocation;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class ConsumeStock
{
    public function handle(array $data): array
    {
        $existing = StockMovement::query()
            ->where('request_key', $data['request_key'] ?? '')
            ->first();

        if ($existing) {
            $allocations = StockCostAllocation::query()
                ->where('request_key', $data['request_key'])
                ->get();

            return [
                'movement' => $existing,
                'allocations' => $allocations,
                'cost_total' => $this->allocationCost($allocations),
                'cost_incomplete' => $allocations->count() === 0
                    || bccomp(
                        $this->allocatedQuantity($allocations),
                        ltrim((string) $existing->quantity, '-'),
                        3,
                    ) < 0,
            ];
        }

        $validated = validator($data, [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001'],
            'occurred_at' => ['required', 'date'],
            'request_key' => ['required', 'string', 'max:100', 'unique:stock_movements,request_key'],
            'service_consumption_id' => ['nullable', 'integer'],
            'reason' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ], [
            'quantity.min' => __('inventory.quantity_must_not_be_negative'),
        ])->validate();

        $product = Product::findOrFail($validated['product_id']);
        $remaining = bcadd((string) $validated['quantity'], '0', 3);
        $costIncomplete = false;

        return DB::transaction(function () use ($validated, $product, &$costIncomplete): array {
            $movement = StockMovement::create([
                'product_id' => $product->id,
                'quantity' => '-'.bcadd((string) $validated['quantity'], '0', 3),
                'unit' => $product->unit === 'custom'
                    ? ($product->custom_unit ?: 'custom')
                    : $product->unit,
                'type' => 'service_consumption',
                'occurred_at' => $validated['occurred_at'],
                'purchase_item_id' => null,
                'reason' => $validated['reason'] ?? 'Service consumption',
                'note' => $validated['note'] ?? null,
                'reverses_id' => null,
                'request_key' => $validated['request_key'],
            ]);

            $allocations = collect();
            $needed = bcadd((string) $validated['quantity'], '0', 3);

            $layers = StockCostLayer::query()
                ->where('product_id', $product->id)
                ->orderBy('received_at')
                ->orderBy('id')
                ->with('allocations')
                ->get();

            foreach ($layers as $layer) {
                if (bccomp($needed, '0', 3) <= 0) {
                    break;
                }

                $allocated = '0';
                foreach ($layer->allocations as $allocation) {
                    $allocated = bcadd($allocated, (string) $allocation->quantity, 3);
                }

                $remainingInLayer = bcsub((string) $layer->received_quantity, $allocated, 3);
                if (bccomp($remainingInLayer, '0', 3) <= 0) {
                    continue;
                }

                $take = bccomp($needed, $remainingInLayer, 3) <= 0
                    ? $needed
                    : $remainingInLayer;

                $allocation = StockCostAllocation::create([
                    'service_consumption_id' => $validated['service_consumption_id'] ?? null,
                    'stock_cost_layer_id' => $layer->id,
                    'quantity' => $take,
                    'unit_cost' => $layer->unit_cost,
                    'currency' => $layer->currency,
                    'request_key' => $validated['request_key'],
                ]);

                $allocations->push($allocation);
                $needed = bcsub($needed, $take, 3);
            }

            $costIncomplete = bccomp($needed, '0', 3) > 0;

            return [
                'movement' => $movement,
                'allocations' => $allocations,
                'cost_total' => $this->allocationCost($allocations),
                'cost_incomplete' => $costIncomplete,
            ];
        });
    }

    private function allocationCost(iterable $allocations): string
    {
        $total = '0';
        foreach ($allocations as $allocation) {
            $total = bcadd(
                $total,
                bcmul((string) $allocation->quantity, (string) $allocation->unit_cost, 6),
                6,
            );
        }

        return rtrim(rtrim($total, '0'), '.') ?: '0';
    }

    private function allocatedQuantity(iterable $allocations): string
    {
        $quantity = '0';
        foreach ($allocations as $allocation) {
            $quantity = bcadd($quantity, (string) $allocation->quantity, 3);
        }

        return $quantity;
    }
}
