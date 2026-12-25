<?php

use App\Actions\Payments\ApplyClientCredit;
use App\Actions\Payments\RecordClientDeposit;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientCreditMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('an advance deposit without appointment creates a positive credit movement', function () {
    $client = Client::factory()->create();

    $movement = app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '250.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'note' => 'Advance deposit',
        'request_key' => 'deposit-250-1',
    ]);

    expect($movement->type)->toBe('deposit')
        ->and($movement->amount->amount())->toBe('250.00')
        ->and($movement->appointment_id)->toBeNull()
        ->and($movement->client_payment_id)->toBeNull();

    expect(app(ApplyClientCredit::class)->balance($client->id))->toBe('250.00');
});

test('a client deposit rejects currencies outside the v1 currency', function () {
    $client = Client::factory()->create();

    expect(fn () => app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '50.00',
        'currency' => 'USD',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'deposit-usd-rejected',
    ]))->toThrow(ValidationException::class);

    expect(ClientCreditMovement::count())->toBe(0);
});

test('applying credit reduces the available balance', function () {
    $client = Client::factory()->create();

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '250.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'deposit-250-2',
    ]);

    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '200.00']);

    $movement = app(ApplyClientCredit::class)->handle([
        'client_id' => $client->id,
        'appointment_id' => $appointment->id,
        'amount' => '200.00',
        'occurred_at' => '2026-12-25 11:00:00',
        'request_key' => 'apply-200-1',
    ]);

    expect($movement->type)->toBe('applied')
        ->and($movement->amount->amount())->toBe('-200.00')
        ->and($movement->appointment_id)->toBe($appointment->id);

    expect(app(ApplyClientCredit::class)->balance($client->id))->toBe('50.00');
});

test('applying more credit than available is rejected', function () {
    $client = Client::factory()->create();

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'deposit-100-1',
    ]);

    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '200.00']);

    try {
        app(ApplyClientCredit::class)->handle([
            'client_id' => $client->id,
            'appointment_id' => $appointment->id,
            'amount' => '150.00',
            'occurred_at' => '2026-12-25 11:00:00',
            'request_key' => 'apply-150-1',
        ]);
        $this->fail('Expected validation exception');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('amount');
    }

    expect(app(ApplyClientCredit::class)->balance($client->id))->toBe('100.00');
});

test('double submit with same request_key is idempotent', function () {
    $client = Client::factory()->create();

    $data = [
        'client_id' => $client->id,
        'amount' => '250.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'deposit-idempotent-1',
    ];

    $first = app(RecordClientDeposit::class)->handle($data);
    $second = app(RecordClientDeposit::class)->handle($data);

    expect($first->id)->toBe($second->id)
        ->and(ClientCreditMovement::count())->toBe(1);
});

test('applying credit to another client appointment is rejected', function () {
    $client1 = Client::factory()->create();
    $client2 = Client::factory()->create();

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client1->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'deposit-cross-1',
    ]);

    $appointment = Appointment::factory()->create(['client_id' => $client2->id, 'final_charge' => '50.00']);

    try {
        app(ApplyClientCredit::class)->handle([
            'client_id' => $client1->id,
            'appointment_id' => $appointment->id,
            'amount' => '50.00',
            'occurred_at' => '2026-12-25 11:00:00',
            'request_key' => 'apply-cross-1',
        ]);
        $this->fail('Expected validation exception');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('appointment_id');
    }
});
