<?php

namespace App\Actions\Inventory;

use App\Models\Product;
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

        $product = Product::findOrFail($validated['product_id']);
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

        return DB::transaction(function () use ($validated, $product, $quantity): StockMovement {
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

            return StockMovement::create([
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
        });
    }
}
