<?php

namespace App\Actions\Inventory;

use App\Models\Product;
use App\Models\StockCostAllocation;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordStockMovement
{
    public function handle(array $data): StockMovement
    {
        if (! empty($data['request_key'])) {
            $existing = StockMovement::query()
                ->where('request_key', $data['request_key'])
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $validated = validator($data, [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'type' => ['required', 'in:manual_increase,manual_decrease,correction'],
            'quantity' => ['required', 'numeric', 'decimal:0,3'],
            'reason' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
            'occurred_at' => ['required', 'date'],
            'stock_cost_layer_id' => ['nullable', 'integer', 'exists:stock_cost_layers,id'],
            'request_key' => ['nullable', 'string', 'max:100', 'unique:stock_movements,request_key'],
            'reverses_id' => ['nullable', 'integer', 'exists:stock_movements,id'],
        ], [
            'quantity.min' => __('inventory.quantity_must_not_be_negative'),
        ])->validate();

        if (
            in_array($validated['type'], ['manual_increase', 'manual_decrease'], true)
            && bccomp((string) $validated['quantity'], '0', 3) < 0
        ) {
            throw ValidationException::withMessages([
                'quantity' => __('inventory.quantity_must_not_be_negative'),
            ]);
        }

        if ($validated['request_key']) {
            $existing = StockMovement::query()
                ->where('request_key', $validated['request_key'])
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $quantity = (string) $validated['quantity'];
        $quantity = rtrim(rtrim($quantity, '0'), '.');
        $quantity = $quantity === '' ? '0' : $quantity;

        if ($validated['type'] === 'manual_decrease') {
            if (bccomp($quantity, '0', 3) > 0) {
                $quantity = '-'.$quantity;
            }
        } elseif ($validated['type'] === 'manual_increase') {
            $quantity = ltrim($quantity, '+');
        }

        if ($validated['type'] !== 'manual_decrease' && ! empty($validated['stock_cost_layer_id'])) {
            throw ValidationException::withMessages([
                'stock_cost_layer_id' => __('inventory.batch_selection_only_for_decrease'),
            ]);
        }

        return DB::transaction(function () use ($validated, $quantity): StockMovement {
            $product = Product::query()->lockForUpdate()->findOrFail($validated['product_id']);

            if (isset($validated['reverses_id'])) {
                $original = StockMovement::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['reverses_id']);

                $alreadyReversed = StockMovement::query()
                    ->where('reverses_id', $original->id)
                    ->exists();

                if (
                    $original->product_id !== $product->id
                    || bccomp(bcadd((string) $original->quantity, $quantity, 3), '0', 3) !== 0
                    || $alreadyReversed
                ) {
                    throw ValidationException::withMessages([
                        'reverses_id' => __('validation.exists', [
                            'attribute' => __('inventory.stock_movement'),
                        ]),
                    ]);
                }
            }

            $movement = StockMovement::create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit' => $product->unit === 'custom' ? ($product->custom_unit ?: 'custom') : $product->unit,
                'type' => $validated['type'],
                'occurred_at' => $validated['occurred_at'],
                'purchase_item_id' => null,
                'reason' => $validated['reason'],
                'note' => $validated['note'] ?? null,
                'reverses_id' => $validated['reverses_id'] ?? null,
                'request_key' => $validated['request_key'] ?? null,
            ]);

            if ($validated['type'] === 'manual_decrease') {
                $this->allocateWriteOff(
                    $movement,
                    $product,
                    ltrim($quantity, '-'),
                    isset($validated['stock_cost_layer_id'])
                        ? (int) $validated['stock_cost_layer_id']
                        : null,
                );
            }

            return $movement;
        });
    }

    private function allocateWriteOff(
        StockMovement $movement,
        Product $product,
        string $quantity,
        ?int $specificLayerId,
    ): void {
        $layersQuery = StockCostLayer::query()
            ->where('product_id', $product->id)
            ->orderBy('received_at')
            ->orderBy('id')
            ->with('allocations')
            ->lockForUpdate();

        if ($specificLayerId !== null) {
            $layersQuery->whereKey($specificLayerId);
        }

        $layers = $layersQuery->get();

        if ($specificLayerId !== null && $layers->isEmpty()) {
            throw ValidationException::withMessages([
                'stock_cost_layer_id' => __('inventory.batch_must_belong_to_product'),
            ]);
        }

        $needed = $quantity;

        foreach ($layers as $layer) {
            if (bccomp($needed, '0', 3) <= 0) {
                break;
            }

            $allocated = '0';
            foreach ($layer->allocations as $allocation) {
                $allocated = bcadd($allocated, (string) $allocation->quantity, 3);
            }

            $remaining = bcsub((string) $layer->received_quantity, $allocated, 3);
            if (bccomp($remaining, '0', 3) <= 0) {
                continue;
            }

            $take = bccomp($needed, $remaining, 3) <= 0 ? $needed : $remaining;

            StockCostAllocation::create([
                'service_consumption_id' => null,
                'stock_movement_id' => $movement->id,
                'stock_cost_layer_id' => $layer->id,
                'quantity' => $take,
                'unit_cost' => $layer->unit_cost,
                'currency' => $layer->currency,
                'request_key' => $movement->request_key,
            ]);

            $needed = bcsub($needed, $take, 3);
        }
    }
}
