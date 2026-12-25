<?php

use App\Actions\Purchases\RecordPurchase;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('purchase page renders empty state', function () {
    Livewire::test('pages::purchases.index')
        ->assertOk()
        ->assertSee('No purchases found.');
});

test('recording a purchase adds stock and retains cost layers', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create([
        'unit' => 'pcs',
        'min_stock' => '1.000',
    ]);

    $purchase = app(RecordPurchase::class)->handle([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-22',
        'invoice_ref' => 'INV-100',
        'due_on' => '2027-01-22',
        'paid_now' => '25.00',
        'request_key' => 'purchase-cost-test',
        'lines' => [
            [
                'product_id' => $product->id,
                'quantity' => '5.000',
                'line_cost' => '125.00',
            ],
        ],
    ]);

    expect(Purchase::count())->toBe(1)
        ->and($purchase->total_cost->amount())->toBe('125.00')
        ->and(StockMovement::where('product_id', $product->id)->count())->toBe(1)
        ->and(StockCostLayer::where('product_id', $product->id)->firstOrFail()->unit_cost->amount())->toBe('25.000000')
        ->and(SupplierPayment::where('purchase_id', $purchase->id)->sum('amount'))->toBe(2500);
});

test('a double submit creates one purchase and one stock movement', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create(['unit' => 'ml']);
    $data = [
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-22',
        'invoice_ref' => null,
        'due_on' => null,
        'paid_now' => '0',
        'request_key' => 'purchase-idempotent',
        'lines' => [[
            'product_id' => $product->id,
            'quantity' => '10.000',
            'line_cost' => '80.00',
        ]],
    ];

    $first = app(RecordPurchase::class)->handle($data);
    $second = app(RecordPurchase::class)->handle($data);

    expect($second->id)->toBe($first->id)
        ->and(Purchase::count())->toBe(1)
        ->and(StockMovement::where('product_id', $product->id)->count())->toBe(1)
        ->and(StockCostLayer::where('product_id', $product->id)->count())->toBe(1)
        ->and(SupplierPayment::count())->toBe(0);
});

test('paid now cannot exceed the purchase total', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create(['unit' => 'pcs']);

    try {
        app(RecordPurchase::class)->handle([
            'supplier_id' => $supplier->id,
            'purchased_on' => '2026-12-22',
            'invoice_ref' => null,
            'due_on' => null,
            'paid_now' => '101.00',
            'request_key' => 'purchase-overpay',
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => '1.000',
                'line_cost' => '100.00',
            ]],
        ]);

        $this->fail('Overpaying purchase should be rejected');
    } catch (ValidationException) {
        expect(Purchase::count())->toBe(0)
            ->and(StockMovement::count())->toBe(0);
    }
});

test('purchase detail renders items and payment history', function () {
    $supplier = Supplier::factory()->create(['name' => 'Detail Supplier']);
    $product = Product::factory()->create(['name' => 'Detail Product', 'unit' => 'pcs']);
    $purchase = app(RecordPurchase::class)->handle([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-22',
        'paid_now' => '20.00',
        'request_key' => 'purchase-detail-test',
        'lines' => [[
            'product_id' => $product->id,
            'quantity' => '2.000',
            'line_cost' => '50.00',
        ]],
    ]);

    Livewire::test('pages::purchases.index')
        ->call('openPurchaseDetailModal', $purchase->id)
        ->assertSet('showPurchaseDetailModal', true)
        ->assertSee('Detail Supplier')
        ->assertSee('Detail Product')
        ->assertSee('Payment history');
});
