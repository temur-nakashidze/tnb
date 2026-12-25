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
        ->and(ClientPaymentAllocation::where('kind', 'charge')->sum('amount'))->toBe(10000);

    $appointment->refresh();
    $charge = $appointment->allocations()->where('kind', 'charge')->sum('amount');
    expect($charge)->toBe(10000)
        ->and(18000 - $charge)->toBe(8000);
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
    expect($charge)->toBe(11000)
        ->and(18000 - $charge)->toBe(7000);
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

    expect(ClientCreditMovement::where('client_id', $client->id)
        ->where('type', 'deposit')
        ->sum('amount'))->toBe(1000);

    $charge = $appointment->allocations()->where('kind', 'charge')->sum('amount');
    expect($charge)->toBe(15000)
        ->and(15000 - $charge)->toBe(0);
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
    expect($payment->amount->amount())->toBe('180.00')
        ->and($payment->allocations()->where('kind', 'tip')->sum('amount'))->toBe(1000)
        ->and(ClientCreditMovement::where('type', 'deposit')->sum('amount'))->toBe(2000);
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
    expect($charge)->toBe(15000)
        ->and(15000 - $charge)->toBe(0)
        ->and(ClientCreditMovement::count())->toBe(0);
});
