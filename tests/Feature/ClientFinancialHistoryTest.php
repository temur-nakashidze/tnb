<?php

use App\Actions\Payments\RecordClientDeposit;
use App\Actions\Payments\RecordClientPayment;
use App\Actions\Payments\RefundClient;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientCreditMovement;
use App\Models\ClientPaymentAllocation;
use App\Queries\Reports\ClientFinancialHistoryQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('financial history mixes payments, credit deposits and refunds sorted by date', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '150.00',
        'starts_at' => '2026-12-25 10:00:00',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:30:00',
        'request_key' => 'payment-history-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '200.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-26 09:00:00',
        'request_key' => 'deposit-history-1',
    ]);

    $allocation = ClientPaymentAllocation::query()->firstOrFail();
    app(RefundClient::class)->handle([
        'client_id' => $client->id,
        'source' => 'payment',
        'client_payment_allocation_id' => $allocation->id,
        'amount' => '50.00',
        'currency' => 'EUR',
        'reason' => 'Partial refund',
        'refunded_at' => '2026-12-27 10:00:00',
        'request_key' => 'refund-history-1',
    ]);

    $history = app(ClientFinancialHistoryQuery::class)->history($client->id);

    expect($history)->toHaveCount(3)
        ->and($history->first()['type'])->toBe('refund')
        ->and($history->first()['date']->format('Y-m-d H:i'))->toBe('2026-12-27 10:00')
        ->and($history->first()['amount'])->toBe('-50.00')
        ->and($history->get(1)['type'])->toBe('credit')
        ->and($history->get(1)['kind'])->toBe('deposit')
        ->and($history->get(2)['type'])->toBe('payment')
        ->and($history->get(2)['kind'])->toBe('charge');
});

test('financial history is empty for a client with no activity', function () {
    $client = Client::factory()->create();

    expect(app(ClientFinancialHistoryQuery::class)->history($client->id))->toHaveCount(0);
});

test('credit applied movement is excluded from history (reflected in payment rows)', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '100.00']);

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'deposit-applied-1',
    ]);

    ClientCreditMovement::create([
        'client_id' => $client->id,
        'type' => 'applied',
        'amount' => '-50.00',
        'appointment_id' => $appointment->id,
        'occurred_at' => '2026-12-25 11:00:00',
        'request_key' => 'credit-applied-history-1',
    ]);

    $history = app(ClientFinancialHistoryQuery::class)->history($client->id);

    expect($history)->toHaveCount(1)
        ->and($history->first()['type'])->toBe('credit')
        ->and($history->first()['kind'])->toBe('deposit');
});
