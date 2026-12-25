<?php

namespace App\Actions\Payments;

use App\DTOs\Money;
use App\Models\ClientCreditMovement;
use App\Models\ClientPayment;
use App\Models\ClientPaymentAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordClientPayment
{
    public function handle(array $data): ClientPayment
    {
        $existing = ClientPayment::query()
            ->where('request_key', $data['request_key'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $validated = validator($data, [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'currency' => ['required', 'string', 'in:EUR'],
            'received_at' => ['required', 'date'],
            'note' => ['nullable', 'string'],
            'request_key' => ['required', 'string', 'max:100', 'unique:client_payments,request_key'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.appointment_id' => [
                'required_with:allocations',
                'integer',
                Rule::exists('appointments', 'id')->where('client_id', $data['client_id'] ?? null),
            ],
            'allocations.*.kind' => ['required_with:allocations', 'string', 'in:charge,tip'],
            'allocations.*.amount' => ['required_with:allocations', 'numeric', 'decimal:0,2', 'min:0'],
            'credit_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
        ])->validate();

        $paymentAmount = Money::of((string) $validated['amount']);
        $creditAmount = Money::of((string) ($validated['credit_amount'] ?? '0'));

        $allocationsTotal = Money::zero();
        foreach ($validated['allocations'] ?? [] as $allocation) {
            $allocationsTotal = $allocationsTotal->add(Money::of((string) $allocation['amount']));
        }

        $explained = $allocationsTotal->add($creditAmount);
        if ($explained->compareTo($paymentAmount) !== 0) {
            throw ValidationException::withMessages([
                'amount' => __('payments.allocations_must_equal_payment'),
            ]);
        }

        return DB::transaction(function () use ($validated, $paymentAmount, $creditAmount): ClientPayment {
            $payment = ClientPayment::create([
                'client_id' => $validated['client_id'],
                'amount' => $paymentAmount,
                'currency' => $validated['currency'],
                'received_at' => $validated['received_at'],
                'note' => $validated['note'] ?? null,
                'reverses_id' => null,
                'request_key' => $validated['request_key'],
            ]);

            foreach ($validated['allocations'] ?? [] as $allocation) {
                ClientPaymentAllocation::create([
                    'client_payment_id' => $payment->id,
                    'appointment_id' => $allocation['appointment_id'],
                    'kind' => $allocation['kind'],
                    'amount' => Money::of((string) $allocation['amount']),
                ]);
            }

            if ($creditAmount->isPositive()) {
                ClientCreditMovement::create([
                    'client_id' => $validated['client_id'],
                    'type' => 'deposit',
                    'amount' => $creditAmount,
                    'appointment_id' => null,
                    'client_payment_id' => $payment->id,
                    'refund_id' => null,
                    'occurred_at' => $validated['received_at'],
                    'note' => 'Payment excess kept as client credit',
                    'request_key' => $validated['request_key'].'-credit',
                ]);
            }

            return $payment->load(['client', 'allocations.appointment']);
        });
    }
}
