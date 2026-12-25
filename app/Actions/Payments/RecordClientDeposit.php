<?php

namespace App\Actions\Payments;

use App\DTOs\Money;
use App\Models\ClientCreditMovement;
use Illuminate\Support\Facades\DB;

class RecordClientDeposit
{
    public function handle(array $data): ClientCreditMovement
    {
        $existing = ClientCreditMovement::query()
            ->where('request_key', $data['request_key'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $validated = validator($data, [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'currency' => ['required', 'string', 'in:EUR'],
            'occurred_at' => ['required', 'date'],
            'note' => ['nullable', 'string'],
            'request_key' => ['required', 'string', 'max:100', 'unique:client_credit_movements,request_key'],
        ])->validate();

        return DB::transaction(function () use ($validated): ClientCreditMovement {
            $amount = Money::of((string) $validated['amount']);

            return ClientCreditMovement::create([
                'client_id' => $validated['client_id'],
                'type' => 'deposit',
                'amount' => $amount,
                'appointment_id' => null,
                'client_payment_id' => null,
                'refund_id' => null,
                'occurred_at' => $validated['occurred_at'],
                'note' => $validated['note'] ?? null,
                'request_key' => $validated['request_key'],
            ])->load('client');
        });
    }
}
