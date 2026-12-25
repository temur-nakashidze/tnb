<?php

namespace App\Actions\Payments;

use App\DTOs\Money;
use App\Models\ClientCreditMovement;
use App\Models\ClientPaymentAllocation;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundClient
{
    public function handle(array $data): Refund
    {
        $existing = Refund::query()
            ->where('request_key', $data['request_key'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $validated = validator($data, [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'source' => ['required', 'string', 'in:payment,credit'],
            'client_payment_allocation_id' => ['nullable', 'integer', 'exists:client_payment_allocations,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'currency' => ['required', 'string', 'in:EUR'],
            'reason' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'refunded_at' => ['required', 'date'],
            'request_key' => ['required', 'string', 'max:100', 'unique:refunds,request_key'],
        ])->validate();

        $amount = Money::of((string) $validated['amount']);

        if ($validated['source'] === 'payment') {
            $allocation = ClientPaymentAllocation::query()
                ->with('payment')
                ->findOrFail($validated['client_payment_allocation_id']);

            if ($allocation->payment->client_id !== $validated['client_id']) {
                throw ValidationException::withMessages([
                    'client_payment_allocation_id' => __('validation.exists', [
                        'attribute' => __('refunds.payment_refund'),
                    ]),
                ]);
            }

            $refundable = $this->refundableAmount((int) $validated['client_payment_allocation_id']);
            if ($amount->compareTo(Money::of($refundable)) > 0) {
                throw ValidationException::withMessages([
                    'amount' => __('refunds.amount_exceeds_refundable', ['refundable' => $refundable]),
                ]);
            }
        }

        if ($validated['source'] === 'credit') {
            $balance = $this->balance($validated['client_id']);
            if ($amount->compareTo(Money::of($balance)) > 0) {
                throw ValidationException::withMessages([
                    'amount' => __('credits.insufficient_credit_balance', ['balance' => $balance]),
                ]);
            }
        }

        return DB::transaction(function () use ($validated, $amount): Refund {
            $refund = Refund::create([
                'client_id' => $validated['client_id'],
                'source' => $validated['source'],
                'client_payment_allocation_id' => $validated['client_payment_allocation_id'] ?? null,
                'amount' => $amount,
                'currency' => $validated['currency'],
                'reason' => $validated['reason'],
                'refunded_at' => $validated['refunded_at'],
                'request_key' => $validated['request_key'],
            ]);

            if ($validated['source'] === 'credit') {
                $this->refundCredit($validated['client_id'], $amount, $validated['refunded_at'], $refund->id, $validated['note'] ?? null);
            }

            return $refund->load(['client', 'clientPaymentAllocation']);
        });
    }

    private function refundCredit(string $clientId, Money $amount, string $refundedAt, int $refundId, ?string $note): void
    {
        $balance = ClientCreditMovement::query()
            ->where('client_id', $clientId)
            ->sum('amount');
        $balance = Money::fromMinorUnits((int) $balance);

        if ($amount->compareTo($balance) > 0) {
            throw ValidationException::withMessages([
                'amount' => __('credits.insufficient_credit_balance', ['balance' => $balance]),
            ]);
        }

        ClientCreditMovement::create([
            'client_id' => $clientId,
            'type' => 'refund',
            'amount' => $amount->negate(),
            'appointment_id' => null,
            'client_payment_id' => null,
            'refund_id' => $refundId,
            'occurred_at' => $refundedAt,
            'note' => $note ?? 'Credit refund',
            'request_key' => 'credit-refund-'.$refundId,
        ]);
    }

    public function refundableAmount(int $allocationId): string
    {
        $allocation = ClientPaymentAllocation::findOrFail($allocationId);
        $allocationAmount = $allocation->amount;

        $refunded = Refund::query()
            ->where('client_payment_allocation_id', $allocationId)
            ->where('source', 'payment')
            ->sum('amount');
        $refunded = Money::fromMinorUnits((int) $refunded);

        return $allocationAmount->subtract($refunded)->amount();
    }

    public function balance(int $clientId): string
    {
        $balance = ClientCreditMovement::query()
            ->where('client_id', $clientId)
            ->sum('amount');

        return Money::fromMinorUnits((int) $balance)->amount();
    }
}
