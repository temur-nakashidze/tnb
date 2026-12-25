<?php

use App\Actions\Payments\RecordClientPayment;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientCreditMovement;
use App\Models\ClientPayment;
use App\Models\ClientPaymentAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('a partial payment reduces the appointment debt', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '180.00',
        'currency' => 'EUR',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:30:00',
        'request_key' => 'payment-partial-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '100.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    expect(ClientPayment::count())->toBe(1)
        ->and(bcadd((string) ClientPaymentAllocation::where('kind', 'charge')->sum('amount'), '0', 2))->toBe('100.00');

    $appointment->refresh();
    $charge = $appointment->allocations()->where('kind', 'charge')->sum('amount');
    expect(bcadd((string) $charge, '0', 2))->toBe('100.00');
    expect(bcsub('180.00', bcadd((string) $charge, '0', 2), 2))->toBe('80.00');
});

test('a payment cannot allocate funds to another client appointment', function () {
    $client = Client::factory()->create();
    $otherClient = Client::factory()->create();
    $otherAppointment = Appointment::factory()->create([
        'client_id' => $otherClient->id,
        'final_charge' => '100.00',
        'currency' => 'EUR',
    ]);

    expect(fn () => app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '50.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:30:00',
        'request_key' => 'payment-other-client-appointment',
        'allocations' => [
            ['appointment_id' => $otherAppointment->id, 'kind' => 'charge', 'amount' => '50.00'],
        ],
        'credit_amount' => '0.00',
    ]))->toThrow(ValidationException::class);

    expect(ClientPayment::count())->toBe(0)
        ->and(ClientPaymentAllocation::count())->toBe(0);
});

test('a payment rejects currencies outside the v1 currency', function () {
    $client = Client::factory()->create();

    expect(fn () => app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '50.00',
        'currency' => 'USD',
        'received_at' => '2026-12-25 10:30:00',
        'request_key' => 'payment-usd-rejected',
        'allocations' => [],
        'credit_amount' => '50.00',
    ]))->toThrow(ValidationException::class);

    expect(ClientPayment::count())->toBe(0);
});

test('multiple payments accumulate against the charge', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '180.00',
        'currency' => 'EUR',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '60.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'payment-multi-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '60.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '50.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 11:00:00',
        'request_key' => 'payment-multi-2',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '50.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $charge = $appointment->allocations()->where('kind', 'charge')->sum('amount');
    expect(bcadd((string) $charge, '0', 2))->toBe('110.00')
        ->and(bcsub('180.00', bcadd((string) $charge, '0', 2), 2))->toBe('70.00');
});

test('excess cash is kept as client credit, not tip', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '150.00',
        'currency' => 'EUR',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '160.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:30:00',
        'request_key' => 'payment-excess-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
        ],
        'credit_amount' => '10.00',
    ]);

    expect(bcadd((string) ClientCreditMovement::where('client_id', $client->id)
        ->where('type', 'deposit')
        ->sum('amount'), '0', 2))->toBe('10.00');

    $charge = $appointment->allocations()->where('kind', 'charge')->sum('amount');
    expect(bcadd((string) $charge, '0', 2))->toBe('150.00')
        ->and(bcsub('150.00', bcadd((string) $charge, '0', 2), 2))->toBe('0.00');
});

test('double submit with same request_key is idempotent', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '100.00',
        'currency' => 'EUR',
    ]);

    $data = [
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:30:00',
        'request_key' => 'payment-idempotent-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '100.00'],
        ],
        'credit_amount' => '0.00',
    ];

    $first = app(RecordClientPayment::class)->handle($data);
    $second = app(RecordClientPayment::class)->handle($data);

    expect($first->id)->toBe($second->id)
        ->and(ClientPayment::count())->toBe(1)
        ->and(ClientPaymentAllocation::count())->toBe(1);
});

test('charge, tip and credit split sums to the payment amount', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '150.00',
        'currency' => 'EUR',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '180.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:30:00',
        'request_key' => 'payment-split-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
            ['appointment_id' => $appointment->id, 'kind' => 'tip', 'amount' => '10.00'],
        ],
        'credit_amount' => '20.00',
    ]);

    $payment = ClientPayment::first();
    expect($payment->amount)->toBe('180.00')
        ->and(bcadd((string) $payment->allocations()->where('kind', 'tip')->sum('amount'), '0', 2))->toBe('10.00')
        ->and(bcadd((string) ClientCreditMovement::where('type', 'deposit')->sum('amount'), '0', 2))->toBe('20.00');
});

test('a tip never reduces debt and never becomes credit', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '150.00',
        'currency' => 'EUR',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '160.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:30:00',
        'request_key' => 'payment-tip-isolation-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
            ['appointment_id' => $appointment->id, 'kind' => 'tip', 'amount' => '10.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $charge = $appointment->allocations()->where('kind', 'charge')->sum('amount');
    expect(bcadd((string) $charge, '0', 2))->toBe('150.00')
        ->and(bcsub('150.00', bcadd((string) $charge, '0', 2), 2))->toBe('0.00')
        ->and(ClientCreditMovement::count())->toBe(0);
});
