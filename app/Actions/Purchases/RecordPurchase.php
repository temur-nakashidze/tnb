<?php

namespace App\Actions\Purchases;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPurchase
{
    public function handle(array $data): Purchase
    {
        $existing = Purchase::query()
            ->where('request_key', $data['request_key'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $validated = validator($data, [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchased_on' => ['required', 'date'],
            'invoice_ref' => ['nullable', 'string', 'max:255'],
            'due_on' => ['nullable', 'date', 'after_or_equal:purchased_on'],
            'notes' => ['nullable', 'string'],
            'paid_now' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'request_key' => ['required', 'string', 'max:100', 'unique:purchases,request_key'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001'],
            'lines.*.line_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ], [
            'lines.*.quantity.min' => __('purchases.quantity_must_be_positive'),
        ])->validate();

        $total = '0';
        foreach ($validated['lines'] as $line) {
            $total = bcadd($total, (string) $line['line_cost'], 2);
        }
        $total = bcadd($total, '0', 2);

        $paidNow = (string) ($validated['paid_now'] ?? '0');
        $paidNow = rtrim(rtrim($paidNow, '0'), '.');
        $paidNow = $paidNow === '' ? '0' : $paidNow;
        $paidNow = bcadd($paidNow, '0', 2);
        if (bccomp($paidNow, $total, 2) > 0) {
            throw ValidationException::withMessages([
                'paid_now' => __('purchases.paid_now_exceeds_total'),
            ]);
        }

        return DB::transaction(function () use ($validated, $total, $paidNow): Purchase {
            $purchase = Purchase::create([
                'supplier_id' => $validated['supplier_id'],
                'purchased_on' => $validated['purchased_on'],
                'invoice_ref' => $validated['invoice_ref'] ?? null,
                'due_on' => $validated['due_on'] ?? null,
                'total_cost' => $total,
                'currency' => 'EUR',
                'notes' => $validated['notes'] ?? null,
                'request_key' => $validated['request_key'],
            ]);

            foreach ($validated['lines'] as $line) {
                $product = Product::findOrFail($line['product_id']);
                $quantity = rtrim(rtrim((string) $line['quantity'], '0'), '.');
                $quantity = $quantity === '' ? '0' : $quantity;
                $quantity = bcadd($quantity, '0', 3);
                $lineCost = rtrim(rtrim((string) $line['line_cost'], '0'), '.');
                $lineCost = $lineCost === '' ? '0' : $lineCost;
                $lineCost = bcadd($lineCost, '0', 2);

                $item = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit' => $product->unit === 'custom'
                        ? ($product->custom_unit ?: 'custom')
                        : $product->unit,
                    'line_cost' => $lineCost,
                    'currency' => 'EUR',
                ]);

                $movement = StockMovement::create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit' => $item->unit,
                    'type' => 'purchase',
                    'occurred_at' => $validated['purchased_on'].' 00:00:00',
                    'purchase_item_id' => $item->id,
                    'reason' => 'Purchase',
                    'note' => null,
                    'reverses_id' => null,
                    'request_key' => 'purchase-'.$purchase->request_key.'-'.$item->id,
                ]);

                $unitCost = bcdiv($lineCost, $quantity, 6);
                StockCostLayer::create([
                    'product_id' => $product->id,
                    'stock_movement_id' => $movement->id,
                    'received_quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'currency' => 'EUR',
                    'received_at' => $validated['purchased_on'].' 00:00:00',
                ]);
            }

            if (bccomp($paidNow, '0.00', 2) > 0) {
                SupplierPayment::create([
                    'supplier_id' => $purchase->supplier_id,
                    'purchase_id' => $purchase->id,
                    'amount' => $paidNow,
                    'currency' => 'EUR',
                    'paid_on' => $purchase->purchased_on,
                    'note' => 'Paid now',
                    'reverses_id' => null,
                    'request_key' => 'paid-now-'.$purchase->request_key,
                ]);
            }

            return $purchase->load(['supplier', 'items.product', 'payments']);
        });
    }
}
