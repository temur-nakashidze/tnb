<?php

namespace App\Actions\Purchases;

use App\DTOs\Money;
use App\Models\Purchase;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordSupplierPayment
{
    public function handle(array $data): SupplierPayment
    {
        $existing = SupplierPayment::query()
            ->where('request_key', $data['request_key'] ?? '')
            ->first();

        if ($existing) {
            return $existing;
        }

        $validated = validator($data, [
            'purchase_id' => ['required', 'integer', 'exists:purchases,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'paid_on' => ['required', 'date'],
            'note' => ['nullable', 'string'],
            'request_key' => ['required', 'string', 'max:100', 'unique:supplier_payments,request_key'],
        ], [
            'amount.min' => __('purchases.payment_must_be_positive'),
        ])->validate();

        $purchase = Purchase::with('payments')->findOrFail($validated['purchase_id']);
        $amount = Money::of((string) $validated['amount']);
        $paid = Money::zero();

        foreach ($purchase->payments as $payment) {
            $paid = $paid->add($payment->amount);
        }

        $payable = $purchase->total_cost->subtract($paid);

        if ($amount->compareTo($payable) > 0) {
            throw ValidationException::withMessages([
                'amount' => __('purchases.payment_exceeds_payable'),
            ]);
        }

        return DB::transaction(function () use ($purchase, $validated, $amount): SupplierPayment {
            return SupplierPayment::create([
                'supplier_id' => $purchase->supplier_id,
                'purchase_id' => $purchase->id,
                'amount' => $amount,
                'currency' => 'EUR',
                'paid_on' => $validated['paid_on'],
                'note' => $validated['note'] ?? null,
                'reverses_id' => null,
                'request_key' => $validated['request_key'],
            ]);
        });
    }
}
