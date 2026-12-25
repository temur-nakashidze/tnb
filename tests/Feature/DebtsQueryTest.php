<?php

use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientCreditMovement;
use App\Queries\Reports\DebtsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('appointment debt equals charge minus charge allocations', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '180.00',
        'currency' => 'EUR',
    ]);

    $appointment->allocations()->create([
        'kind' => 'charge',
        'amount' => '100.00',
    ]);

    $debt = app(DebtsQuery::class)->appointmentDebt($appointment);

    expect($debt['charge'])->toBe('180.00')
        ->and($debt['paid'])->toBe('100.00')
        ->and($debt['debt'])->toBe('80.00');
});

test('full payment reduces debt to zero', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '180.00',
        'currency' => 'EUR',
    ]);

    $appointment->allocations()->create([
        'kind' => 'charge',
        'amount' => '180.00',
    ]);

    $debt = app(DebtsQuery::class)->appointmentDebt($appointment);

    expect($debt['debt'])->toBe('0.00');
});

test('refund of a charge allocation increases debt back', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '180.00',
        'currency' => 'EUR',
    ]);

    $appointment->allocations()->create([
        'kind' => 'charge',
        'amount' => '180.00',
    ])->refunds()->create([
        'client_id' => $client->id,
        'source' => 'payment',
        'amount' => '50.00',
        'currency' => 'EUR',
        'reason' => 'Partial refund',
        'refunded_at' => '2026-12-26 10:00:00',
        'request_key' => 'refund-debt-1',
    ]);

    $debt = app(DebtsQuery::class)->appointmentDebt($appointment);

    expect($debt['paid'])->toBe('180.00')
        ->and($debt['refunded'])->toBe('50.00')
        ->and($debt['debt'])->toBe('50.00');
});

test('credit applied reduces debt', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '200.00',
        'currency' => 'EUR',
    ]);

    $appointment->allocations()->create([
        'kind' => 'charge',
        'amount' => '150.00',
    ]);

    ClientCreditMovement::create([
        'client_id' => $client->id,
        'type' => 'applied',
        'amount' => '-50.00',
        'appointment_id' => $appointment->id,
        'occurred_at' => '2026-12-25 11:00:00',
        'request_key' => 'credit-applied-1',
    ]);

    $debt = app(DebtsQuery::class)->appointmentDebt($appointment);

    expect($debt['credit_applied'])->toBe('50.00')
        ->and($debt['debt'])->toBe('0.00');
});

test('client debt is the sum over appointments', function () {
    $client = Client::factory()->create();
    $a1 = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '100.00']);
    $a2 = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '200.00']);

    $a1->allocations()->create(['kind' => 'charge', 'amount' => '40.00']);
    $a2->allocations()->create(['kind' => 'charge', 'amount' => '200.00']);

    expect(app(DebtsQuery::class)->clientDebt($client->id))->toBe('60.00');
});

test('client receivables only shows appointments with outstanding debt', function () {
    $client = Client::factory()->create();
    $paid = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '100.00']);
    $unpaid = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '200.00']);

    $paid->allocations()->create(['kind' => 'charge', 'amount' => '100.00']);

    $rows = app(DebtsQuery::class)->clientReceivables();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()['appointment_id'])->toBe($unpaid->id)
        ->and($rows->first()['owed'])->toBe('200.00');
});

test('client receivables computes age and flags overdue over 14 days', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '100.00',
        'starts_at' => now()->subDays(20),
        'ends_at' => now()->subDays(20)->addMinutes(30),
    ]);

    $rows = app(DebtsQuery::class)->clientReceivables();

    expect($rows->first()['age_days'])->toBeGreaterThanOrEqual(20)
        ->and($rows->first()['overdue'])->toBeTrue();
});

test('client receivables shows credit beside debt but does not net it', function () {
    $client = Client::factory()->create();
    ClientCreditMovement::create([
        'client_id' => $client->id,
        'type' => 'deposit',
        'amount' => '100.00',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'credit-beside-1',
    ]);
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '200.00',
    ]);

    $rows = app(DebtsQuery::class)->clientReceivables();

    expect($rows->first()['owed'])->toBe('200.00')
        ->and($rows->first()['credit'])->toBe('100.00');
});
