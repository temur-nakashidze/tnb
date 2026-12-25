<?php

use App\Actions\Inventory\ConsumeStock;
use App\Actions\Payments\ApplyClientCredit;
use App\Actions\Payments\RecordClientDeposit;
use App\DTOs\Money;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Client;
use App\Models\ClientCreditMovement;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceConsumption;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('money value objects keep amounts as integer minor units', function () {
    expect(Money::of('12.34')->minorUnits())->toBe(1234)
        ->and(Money::fromMinorUnits(-250)->amount())->toBe('-2.50');
});

test('non-negative money persists as integer minor units', function () {
    $expense = Expense::factory()->create(['amount' => '12.34']);

    expect(DB::table('expenses')->value('amount'))->toBe(1234)
        ->and($expense->refresh()->amount->minorUnits())->toBe(1234);
});

test('negative client credit ledger amounts persist as signed minor units', function () {
    $client = Client::factory()->create();
    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-25 10:00:00',
        'request_key' => 'minor-unit-credit-deposit',
    ]);
    $appointment = Appointment::factory()->create(['client_id' => $client->id]);

    $movement = app(ApplyClientCredit::class)->handle([
        'client_id' => $client->id,
        'appointment_id' => $appointment->id,
        'amount' => '25.50',
        'occurred_at' => '2026-12-25 11:00:00',
        'request_key' => 'minor-unit-credit-apply',
    ]);

    expect(DB::table('client_credit_movements')->where('id', $movement->id)->value('amount'))->toBe(-2550)
        ->and($movement->refresh()->amount->minorUnits())->toBe(-2550)
        ->and(ClientCreditMovement::query()->where('client_id', $client->id)->sum('amount'))->toBe(7450);
});

test('a final service cost rounds half-up after the FIFO calculation', function () {
    $client = Client::factory()->create();
    $service = Service::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id]);
    $appointmentService = AppointmentService::factory()->create([
        'appointment_id' => $appointment->id,
        'service_id' => $service->id,
    ]);
    $product = Product::factory()->create(['unit' => 'pcs']);
    $purchaseMovement = StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '3.000',
        'unit' => 'pcs',
        'type' => 'purchase',
        'occurred_at' => '2026-12-20 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'minor-unit-rounding-purchase',
    ]);
    StockCostLayer::create([
        'product_id' => $product->id,
        'stock_movement_id' => $purchaseMovement->id,
        'received_quantity' => '3.000',
        'unit_cost' => '3.333333',
        'currency' => 'EUR',
        'received_at' => '2026-12-20 10:00:00',
    ]);

    $result = app(ConsumeStock::class)->handle([
        'product_id' => $product->id,
        'quantity' => '3.000',
        'occurred_at' => '2026-12-21 10:00:00',
        'request_key' => 'minor-unit-rounding-consumption',
    ]);
    $consumption = ServiceConsumption::factory()->create([
        'appointment_service_id' => $appointmentService->id,
        'product_id' => $product->id,
        'stock_movement_id' => $result['movement']->id,
        'cost_total' => $result['cost_total'],
    ]);

    expect(DB::table('service_consumptions')->where('id', $consumption->id)->value('cost_total'))->toBe(1000)
        ->and($consumption->refresh()->cost_total->amount())->toBe('10.00');
});

test('the migration preserves legacy decimal amounts as integer minor units', function () {
    $expense = Expense::factory()->create(['amount' => '12.34']);
    $migration = require database_path('migrations/2026_12_25_224141_convert_money_columns_to_integer_minor_units.php');

    $migration->down();
    DB::table('expenses')->where('id', $expense->id)->update(['amount' => '12.34']);
    $migration->up();

    expect(DB::table('expenses')->where('id', $expense->id)->value('amount'))->toBe(1234);
});
