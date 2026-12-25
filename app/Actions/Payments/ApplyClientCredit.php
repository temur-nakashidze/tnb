<?php

namespace App\Actions\Payments;

use App\DTOs\Money;
use App\Models\Appointment;
use App\Models\ClientCreditMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplyClientCredit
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
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'occurred_at' => ['required', 'date'],
            'note' => ['nullable', 'string'],
            'request_key' => ['required', 'string', 'max:100', 'unique:client_credit_movements,request_key'],
        ])->validate();

        $appointment = Appointment::findOrFail($validated['appointment_id']);
        if ($appointment->client_id !== $validated['client_id']) {
            throw ValidationException::withMessages([
                'appointment_id' => __('credits.appointment_belongs_to_another_client'),
            ]);
        }

        $balance = Money::fromMinorUnits((int) ClientCreditMovement::query()
            ->where('client_id', $validated['client_id'])
            ->sum('amount'));

        $amount = Money::of((string) $validated['amount']);
        if ($amount->compareTo($balance) > 0) {
            throw ValidationException::withMessages([
                'amount' => __('credits.insufficient_credit_balance', ['balance' => $balance]),
            ]);
        }

        return DB::transaction(function () use ($validated, $appointment, $amount): ClientCreditMovement {
            return ClientCreditMovement::create([
                'client_id' => $validated['client_id'],
                'type' => 'applied',
                'amount' => $amount->negate(),
                'appointment_id' => $appointment->id,
                'client_payment_id' => null,
                'refund_id' => null,
                'occurred_at' => $validated['occurred_at'],
                'note' => $validated['note'] ?? 'Applied credit to appointment #'.$appointment->id,
                'request_key' => $validated['request_key'],
            ])->load('client', 'appointment');
        });
    }

    public function balance(int $clientId): string
    {
        $balance = ClientCreditMovement::query()
            ->where('client_id', $clientId)
            ->sum('amount');

        return Money::fromMinorUnits((int) $balance)->amount();
    }
}
