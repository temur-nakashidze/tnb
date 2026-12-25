<?php

use App\Actions\Payments\RecordClientPayment;
use App\Actions\Purchases\RecordSupplierPayment;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Queries\Reports\DashboardQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('dashboard service charges and tips are separate and period-scoped', function () {
    $client = Client::factory()->create();
    $today = '2026-12-25';
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '200.00',
        'currency' => 'EUR',
        'starts_at' => $today.' 10:00:00',
        'ends_at' => $today.' 10:30:00',
        'status' => 'scheduled',
    ]);

    // charge payment within period
    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '200.00',
        'currency' => 'EUR',
        'received_at' => $today.' 11:00:00',
        'request_key' => 'dash-pay-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '200.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    // tip payment within period
    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '30.00',
        'currency' => 'EUR',
        'received_at' => $today.' 11:15:00',
        'request_key' => 'dash-pay-2',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'tip', 'amount' => '30.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    // out-of-period charge (yesterday) must not count
    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '500.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-24 09:00:00',
        'request_key' => 'dash-pay-3',
        'allocations' => [
            ['appointment_id' => Appointment::factory()->create(['client_id' => $client->id])->id, 'kind' => 'charge', 'amount' => '500.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $result = app(DashboardQuery::class)->dashboard('custom', $today, $today);

    expect($result['service_charges'])->toBe('200.00')
        ->and($result['tips'])->toBe('30.00')
        ->and($result['period_label'])->toBe('Custom range');
});

test('dashboard client debt is right-now derived and links to receivables', function () {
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
        'request_key' => 'dash-debt-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '100.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $result = app(DashboardQuery::class)->dashboard('custom', '2026-12-25', '2026-12-25');

    expect($result['client_debt'])->toBe('80.00');
});

test('dashboard supplier debt is right-now derived', function () {
    $supplier = Supplier::factory()->create();
    $purchase = Purchase::factory()->create([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-01',
        'total_cost' => '500.00',
        'currency' => 'EUR',
        'request_key' => 'dash-purchase-1',
    ]);

    app(RecordSupplierPayment::class)->handle([
        'purchase_id' => $purchase->id,
        'amount' => '200.00',
        'paid_on' => '2026-12-05',
        'note' => 'Partial',
        'request_key' => 'dash-sp-1',
    ]);

    $result = app(DashboardQuery::class)->dashboard('custom', '2026-12-25', '2026-12-25');

    expect($result['supplier_debt'])->toBe('300.00');
});

test('dashboard appointment count is period-scoped', function () {
    $client = Client::factory()->create();
    Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '100.00',
        'currency' => 'EUR',
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
    ]);
    Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '100.00',
        'currency' => 'EUR',
        'starts_at' => '2026-12-24 10:00:00',
        'ends_at' => '2026-12-24 10:30:00',
    ]);

    $result = app(DashboardQuery::class)->dashboard('custom', '2026-12-25', '2026-12-25');

    expect($result['appointment_count'])->toBe(1);
});

test('dashboard upcoming appointments, low stock and supplier payments render', function () {
    $client = Client::factory()->create();
    Appointment::factory()->create([
        'client_id' => $client->id,
        'final_charge' => '100.00',
        'currency' => 'EUR',
        'starts_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'ends_at' => now()->addDays(2)->addMinutes(30)->format('Y-m-d H:i:s'),
        'status' => 'scheduled',
    ]);

    $product = Product::factory()->create([
        'name' => 'Botox',
        'unit' => 'pcs',
        'min_stock' => '5.000',
        'is_active' => true,
    ]);
    StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '2.000',
        'unit' => 'pcs',
        'type' => 'purchase',
        'occurred_at' => '2026-12-01 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'dash-stock-1',
    ]);

    $supplier = Supplier::factory()->create();
    Purchase::factory()->create([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-01',
        'due_on' => now()->subDay()->format('Y-m-d'),
        'total_cost' => '400.00',
        'currency' => 'EUR',
        'request_key' => 'dash-purchase-overdue-1',
    ]);

    $result = app(DashboardQuery::class)->dashboard('today', now()->format('Y-m-d'), now()->format('Y-m-d'));

    expect($result['upcoming_appointments'])->not->toBeEmpty()
        ->and($result['low_stock'])->not->toBeEmpty()
        ->and($result['low_stock']->first()['negative'])->toBeFalse()
        ->and($result['has_negative_or_low_stock'])->toBeTrue()
        ->and($result['upcoming_supplier_payments'])->not->toBeEmpty()
        ->and($result['has_overdue_supplier_payment'])->toBeTrue();
});

test('dashboard negative stock triggers warning', function () {
    $product = Product::factory()->create([
        'name' => 'Filler',
        'unit' => 'ml',
        'min_stock' => '1.000',
        'is_active' => true,
    ]);
    StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '-1.000',
        'unit' => 'ml',
        'type' => 'service_consumption',
        'occurred_at' => '2026-12-01 10:00:00',
        'reason' => 'Consumption',
        'request_key' => 'dash-neg-1',
    ]);

    $result = app(DashboardQuery::class)->dashboard('today', now()->format('Y-m-d'), now()->format('Y-m-d'));

    expect($result['low_stock']->first()['negative'])->toBeTrue()
        ->and($result['has_negative_or_low_stock'])->toBeTrue();
});

test('dashboard recent transactions are period-scoped', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '100.00']);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'dash-recent-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '100.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $result = app(DashboardQuery::class)->dashboard('custom', '2026-12-25', '2026-12-25');

    expect($result['recent_transactions'])->not->toBeEmpty();
});
