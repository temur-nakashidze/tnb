<?php

use App\Actions\Payments\RecordClientDeposit;
use App\Actions\Payments\RecordClientPayment;
use App\Actions\Payments\RefundClient;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientCreditMovement;
use App\Models\ClientPaymentAllocation;
use App\Models\Refund;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('a full payment refund creates a refund record and leaves the original payment untouched', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '150.00']);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'payment-refund-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $allocation = ClientPaymentAllocation::query()->firstOrFail();

    $refund = app(RefundClient::class)->handle([
        'client_id' => $client->id,
        'source' => 'payment',
        'client_payment_allocation_id' => $allocation->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'reason' => 'Client cancelled',
        'refunded_at' => '2026-12-26 10:00:00',
        'request_key' => 'refund-full-1',
    ]);

    expect($refund->source)->toBe('payment')
        ->and($refund->amount->amount())->toBe('150.00')
        ->and($refund->client_payment_allocation_id)->toBe($allocation->id)
        ->and($refund->reason)->toBe('Client cancelled');

    // Original payment untouched
    $allocation->refresh();
    expect($allocation->amount->amount())->toBe('150.00')
        ->and(Refund::count())->toBe(1);
});

test('a payment refund cannot be attributed to another client', function () {
    $client = Client::factory()->create();
    $otherClient = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $otherClient->id,
        'final_charge' => '150.00',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $otherClient->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'payment-refund-other-client',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
        ],
        'credit_amount' => '0.00',
    ]);
    $allocation = ClientPaymentAllocation::query()->firstOrFail();

    expect(fn () => app(RefundClient::class)->handle([
        'client_id' => $client->id,
        'source' => 'payment',
        'client_payment_allocation_id' => $allocation->id,
        'amount' => '50.00',
        'currency' => 'EUR',
        'reason' => 'Mismatch',
        'refunded_at' => '2026-12-26 10:00:00',
        'request_key' => 'refund-other-client-payment',
    ]))->toThrow(ValidationException::class);

    expect(Refund::count())->toBe(0);
});

test('a refund rejects currencies outside the v1 currency', function () {
    $client = Client::factory()->create();
    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'deposit-refund-usd-rejected',
    ]);

    expect(fn () => app(RefundClient::class)->handle([
        'client_id' => $client->id,
        'source' => 'credit',
        'amount' => '50.00',
        'currency' => 'USD',
        'reason' => 'Unsupported currency',
        'refunded_at' => '2026-12-26 10:00:00',
        'request_key' => 'refund-usd-rejected',
    ]))->toThrow(ValidationException::class);

    expect(Refund::count())->toBe(0);
});

test('a partial payment refund reduces the refundable amount', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '150.00']);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'payment-refund-2',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $allocation = ClientPaymentAllocation::query()->firstOrFail();

    app(RefundClient::class)->handle([
        'client_id' => $client->id,
        'source' => 'payment',
        'client_payment_allocation_id' => $allocation->id,
        'amount' => '40.00',
        'currency' => 'EUR',
        'reason' => 'Partial',
        'refunded_at' => '2026-12-26 10:00:00',
        'request_key' => 'refund-partial-1',
    ]);

    expect(app(RefundClient::class)->refundableAmount($allocation->id))->toBe('110.00');
});

test('cumulative refunds cannot exceed the refundable amount', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '150.00']);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'payment-refund-3',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $allocation = ClientPaymentAllocation::query()->firstOrFail();

    app(RefundClient::class)->handle([
        'client_id' => $client->id,
        'source' => 'payment',
        'client_payment_allocation_id' => $allocation->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'reason' => 'First',
        'refunded_at' => '2026-12-26 10:00:00',
        'request_key' => 'refund-cum-1',
    ]);

    try {
        app(RefundClient::class)->handle([
            'client_id' => $client->id,
            'source' => 'payment',
            'client_payment_allocation_id' => $allocation->id,
            'amount' => '60.00',
            'currency' => 'EUR',
            'reason' => 'Excess',
            'refunded_at' => '2026-12-26 11:00:00',
            'request_key' => 'refund-cum-2',
        ]);
        $this->fail('Expected validation exception');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('amount');
    }

    expect(Refund::count())->toBe(1);
});

test('a credit refund creates a negative credit movement linked to the refund', function () {
    $client = Client::factory()->create();

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '200.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'deposit-credit-refund-1',
    ]);

    $refund = app(RefundClient::class)->handle([
        'client_id' => $client->id,
        'source' => 'credit',
        'amount' => '80.00',
        'currency' => 'EUR',
        'reason' => 'Credit returned',
        'refunded_at' => '2026-12-26 10:00:00',
        'request_key' => 'refund-credit-1',
    ]);

    expect($refund->source)->toBe('credit');

    $movement = ClientCreditMovement::query()->where('refund_id', $refund->id)->firstOrFail();
    expect($movement->type)->toBe('refund')
        ->and($movement->amount->amount())->toBe('-80.00');

    expect(app(RefundClient::class)->balance($client->id))->toBe('120.00');
});

test('a credit refund exceeding the balance is rejected', function () {
    $client = Client::factory()->create();

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'deposit-credit-refund-2',
    ]);

    try {
        app(RefundClient::class)->handle([
            'client_id' => $client->id,
            'source' => 'credit',
            'amount' => '150.00',
            'currency' => 'EUR',
            'reason' => 'Excess credit refund',
            'refunded_at' => '2026-12-26 10:00:00',
            'request_key' => 'refund-credit-excess-1',
        ]);
        $this->fail('Expected validation exception');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('amount');
    }

    expect(Refund::count())->toBe(0);
});

test('double submit with same request_key is idempotent', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '150.00']);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'payment-refund-idem-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $allocation = ClientPaymentAllocation::query()->firstOrFail();

    $data = [
        'client_id' => $client->id,
        'source' => 'payment',
        'client_payment_allocation_id' => $allocation->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'reason' => 'Idempotent',
        'refunded_at' => '2026-12-26 10:00:00',
        'request_key' => 'refund-idem-1',
    ];

    $first = app(RefundClient::class)->handle($data);
    $second = app(RefundClient::class)->handle($data);

    expect($first->id)->toBe($second->id)
        ->and(Refund::count())->toBe(1);
});
