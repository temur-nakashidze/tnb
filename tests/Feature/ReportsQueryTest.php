<?php

use App\Actions\Expenses\RecordExpense;
use App\Actions\Payments\RecordClientDeposit;
use App\Actions\Payments\RecordClientPayment;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Client;
use App\Models\ExpenseCategory;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Queries\Reports\ReportsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('revenue by period separates service charges, tips and combined, plus net income', function () {
    $client = Client::factory()->create();
    $category = ServiceCategory::factory()->create();
    $service = Service::factory()->create(['service_category_id' => $category->id, 'default_price' => '100.00', 'default_duration_min' => 30]);

    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '130.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 11:00:00',
        'request_key' => 'rev-pay-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '100.00'],
            ['appointment_id' => $appointment->id, 'kind' => 'tip', 'amount' => '30.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $category2 = ExpenseCategory::factory()->create(['name' => 'Rent']);
    app(RecordExpense::class)->handle([
        'expense_category_id' => $category2->id,
        'description' => 'Office rent',
        'amount' => '40.00',
        'currency' => 'EUR',
        'incurred_on' => '2026-12-25',
        'request_key' => 'rev-exp-1',
    ]);

    $result = app(ReportsQuery::class)->revenueByPeriod('2026-12-25', '2026-12-25');

    expect($result['service_charges'])->toBe('100.00')
        ->and($result['tips'])->toBe('30.00')
        ->and($result['revenue_combined'])->toBe('130.00')
        ->and($result['expenses'])->toBe('40.00')
        ->and($result['net_income'])->toBe('90.00');
});

test('out-of-period revenue is excluded', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '500.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-24 09:00:00',
        'request_key' => 'rev-out-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '500.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $result = app(ReportsQuery::class)->revenueByPeriod('2026-12-26', '2026-12-31');

    expect($result['service_charges'])->toBe('0.00')
        ->and($result['revenue_combined'])->toBe('0.00');
});

test('revenue by service aggregates charge allocations', function () {
    $client = Client::factory()->create();
    $service = Service::factory()->create(['default_price' => '100.00']);
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
    ]);

    AppointmentService::factory()->create([
        'appointment_id' => $appointment->id,
        'service_id' => $service->id,
        'name_snapshot' => $service->name,
        'list_price_snapshot' => $service->default_price,
        'agreed_price' => $service->default_price,
        'duration_min_snapshot' => $service->default_duration_min,
        'position' => 0,
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '200.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 11:00:00',
        'request_key' => 'rev-svc-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '200.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $result = app(ReportsQuery::class)->revenueByService(null, null);

    expect($result)->toHaveCount(1)
        ->and($result[0]['amount'])->toBe('200.00');
});

test('client debts are derived correctly', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '180.00',
        'currency' => 'EUR',
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 11:00:00',
        'request_key' => 'rev-debt-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '100.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $debts = app(ReportsQuery::class)->clientDebts(null, null);

    expect($debts)->toHaveCount(1)
        ->and($debts[0]['debt'])->toBe('80.00');
});

test('client credit balances are derived correctly', function () {
    $client = Client::factory()->create();

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '250.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'rev-credit-1',
    ]);

    $credits = app(ReportsQuery::class)->clientCreditBalances();

    expect($credits)->toHaveCount(1)
        ->and($credits[0]['balance'])->toBe('250.00');
});

test('totals aggregates charge tip refund', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
    ]);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 11:00:00',
        'request_key' => 'rev-tot-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '80.00'],
            ['appointment_id' => $appointment->id, 'kind' => 'tip', 'amount' => '20.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $result = app(ReportsQuery::class)->totals('2026-12-25', '2026-12-25');

    expect($result['charge'])->toBe('80.00')
        ->and($result['tip'])->toBe('20.00');
});
