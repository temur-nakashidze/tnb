<?php

use App\Actions\Purchases\RecordPurchase;
use App\Actions\Purchases\RecordSupplierPayment;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Client;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\ServiceConsumption;
use App\Models\StockCostAllocation;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Queries\Reports\PurchasingReportQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('supplier balance equals purchase total minus supplier payments', function () {
    $supplier = Supplier::factory()->create(['name' => 'Jolifill']);
    $purchase = app(RecordPurchase::class)->handle([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-01',
        'total_cost' => '500.00',
        'currency' => 'EUR',
        'request_key' => 'pur-balance-1',
        'lines' => [
            [
                'product_id' => Product::factory()->create(['unit' => 'pcs'])->id,
                'quantity' => '10.000',
                'line_cost' => '500.00',
            ],
        ],
    ]);

    app(RecordSupplierPayment::class)->handle([
        'purchase_id' => $purchase->id,
        'amount' => '200.00',
        'paid_on' => '2026-12-05',
        'note' => 'Partial',
        'request_key' => 'pur-balance-sp-1',
    ]);

    $result = app(PurchasingReportQuery::class)->purchasingReport('2026-12-01', '2026-12-31');

    $balances = $result['supplier_balances'];
    expect($balances)->toHaveCount(1)
        ->and($balances[0]['supplier'])->toBe('Jolifill')
        ->and($balances[0]['total_cost'])->toBe('500.00')
        ->and($balances[0]['paid'])->toBe('200.00')
        ->and($balances[0]['balance'])->toBe('300.00');
});

test('overdue supplier payment flagged when due date passed', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create(['unit' => 'pcs']);

    app(RecordPurchase::class)->handle([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-01',
        'due_on' => '2026-12-10',
        'total_cost' => '100.00',
        'currency' => 'EUR',
        'request_key' => 'pur-overdue-1',
        'lines' => [
            ['product_id' => $product->id, 'quantity' => '1.000', 'line_cost' => '100.00'],
        ],
    ]);

    $result = app(PurchasingReportQuery::class)->purchasingReport(null, null);

    expect($result['supplier_balances'])->toHaveCount(1)
        ->and($result['supplier_balances'][0]['status'])->toBe('overdue');
});

test('inventory quantity equals sum of stock movements', function () {
    $product = Product::factory()->create(['name' => 'Botox', 'unit' => 'pcs', 'min_stock' => '5.000']);

    StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '10.000',
        'unit' => 'pcs',
        'type' => 'purchase',
        'occurred_at' => '2026-12-01 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'pur-inv-1',
    ]);
    StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '-3.000',
        'unit' => 'pcs',
        'type' => 'service_consumption',
        'occurred_at' => '2026-12-05 10:00:00',
        'reason' => 'Consumption',
        'request_key' => 'pur-inv-2',
    ]);

    $result = app(PurchasingReportQuery::class)->purchasingReport(null, null);

    $inventory = $result['inventory'];
    expect($inventory)->toHaveCount(1)
        ->and($inventory[0]['product'])->toBe('Botox')
        ->and($inventory[0]['quantity'])->toBe('7.000')
        ->and($inventory[0]['low'])->toBeFalse()
        ->and($inventory[0]['negative'])->toBeFalse();
});

test('purchasing inventory report loads stock movements in one batch', function () {
    $products = Product::factory()->count(3)->create(['unit' => 'pcs']);

    foreach ($products as $index => $product) {
        StockMovement::create([
            'product_id' => $product->id,
            'quantity' => '2.000',
            'unit' => 'pcs',
            'type' => 'purchase',
            'occurred_at' => '2026-12-01 10:00:00',
            'reason' => 'Purchase',
            'request_key' => 'pur-query-count-'.$index,
        ]);
    }

    $stockMovementQueries = 0;
    DB::listen(function ($query) use (&$stockMovementQueries): void {
        if (str_contains($query->sql, 'stock_movements')) {
            $stockMovementQueries++;
        }
    });

    $result = app(PurchasingReportQuery::class)->purchasingReport(null, null);

    expect($stockMovementQueries)->toBe(1)
        ->and($result['inventory'])->toHaveCount(3)
        ->and($result['inventory'][0]['quantity'])->toBe('2.000');
});

test('negative stock flagged in inventory', function () {
    $product = Product::factory()->create(['name' => 'Filler', 'unit' => 'ml', 'min_stock' => '1.000']);

    StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '-1.000',
        'unit' => 'ml',
        'type' => 'service_consumption',
        'occurred_at' => '2026-12-01 10:00:00',
        'reason' => 'Consumption',
        'request_key' => 'pur-neg-1',
    ]);

    $result = app(PurchasingReportQuery::class)->purchasingReport(null, null);

    expect($result['inventory'])->toHaveCount(1)
        ->and($result['inventory'][0]['negative'])->toBeTrue();
});

test('service margin equals service charge minus material cost', function () {
    $client = Client::factory()->create();
    $product = Product::factory()->create(['unit' => 'ml']);
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
    ]);
    $service = AppointmentService::factory()->create([
        'name_snapshot' => 'Lip Filler',
        'agreed_price' => '150.00',
        'appointment_id' => $appointment->id,
    ]);

    $stockMovement = StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '10.000',
        'unit' => 'ml',
        'type' => 'purchase',
        'occurred_at' => '2026-12-01 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'pur-margin-stock-1',
    ]);

    $costLayer = StockCostLayer::create([
        'product_id' => $product->id,
        'stock_movement_id' => $stockMovement->id,
        'received_quantity' => '10.000',
        'unit_cost' => '20.000000',
        'currency' => 'EUR',
        'received_at' => '2026-12-01 10:00:00',
    ]);

    $consumption = ServiceConsumption::create([
        'appointment_service_id' => $service->id,
        'product_id' => $product->id,
        'quantity' => '1.000',
        'unit' => 'ml',
        'stock_movement_id' => $stockMovement->id,
        'cost_total' => '20.00',
        'cost_incomplete' => false,
        'occurred_at' => '2026-12-25 10:15:00',
    ]);

    StockCostAllocation::create([
        'service_consumption_id' => $consumption->id,
        'stock_cost_layer_id' => $costLayer->id,
        'quantity' => '1.000',
        'unit_cost' => '20.000000',
        'currency' => 'EUR',
        'request_key' => 'pur-margin-1',
    ]);

    $result = app(PurchasingReportQuery::class)->purchasingReport('2026-12-25', '2026-12-25');

    expect($result['service_margins'])->toHaveCount(1)
        ->and($result['service_margins'][0]['service'])->toBe('Lip Filler')
        ->and($result['service_margins'][0]['material_cost'])->toBe('20.00')
        ->and($result['service_margins'][0]['service_charge'])->toBe('150.00')
        ->and($result['service_margins'][0]['margin'])->toBe('130.00')
        ->and($result['service_margins'][0]['cost_incomplete'])->toBeFalse();
});

test('other expenses grouped by category', function () {
    $category = ExpenseCategory::factory()->create(['name' => 'Rent']);

    Expense::create([
        'expense_category_id' => $category->id,
        'description' => 'Office rent',
        'amount' => '300.00',
        'currency' => 'EUR',
        'incurred_on' => '2026-12-05',
        'request_key' => 'pur-exp-1',
    ]);

    $result = app(PurchasingReportQuery::class)->purchasingReport(null, null);

    expect($result['other_expenses'])->toHaveCount(1)
        ->and($result['other_expenses'][0]['category'])->toBe('Rent')
        ->and($result['other_expenses'][0]['amount'])->toBe('300.00');
});
