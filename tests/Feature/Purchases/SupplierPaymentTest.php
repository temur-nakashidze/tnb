<?php

use App\Actions\Purchases\RecordPurchase;
use App\Actions\Purchases\RecordSupplierPayment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Queries\Purchases\SupplierPayableQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('a later supplier payment reduces payable without adding stock', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create(['unit' => 'pcs']);
    $purchase = app(RecordPurchase::class)->handle([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-20',
        'due_on' => '2026-12-30',
        'paid_now' => '0',
        'request_key' => 'payable-purchase',
        'lines' => [[
            'product_id' => $product->id,
            'quantity' => '2.000',
            'line_cost' => '100.00',
        ]],
    ]);
    $stockCount = StockMovement::count();

    $payment = app(RecordSupplierPayment::class)->handle([
        'purchase_id' => $purchase->id,
        'amount' => '40.00',
        'paid_on' => '2026-12-22',
        'request_key' => 'partial-payment',
    ]);

    $purchase->load('payments');
    $query = app(SupplierPayableQuery::class);

    expect($payment->amount->amount())->toBe('40.00')
        ->and($query->purchasePayable($purchase))->toBe('60.00')
        ->and($query->purchaseStatus($purchase))->toBe('partial')
        ->and(StockMovement::count())->toBe($stockCount);
});

test('a supplier payment cannot exceed the purchase payable', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create(['unit' => 'pcs']);
    $purchase = app(RecordPurchase::class)->handle([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-20',
        'paid_now' => '25.00',
        'request_key' => 'overpay-purchase',
        'lines' => [[
            'product_id' => $product->id,
            'quantity' => '1.000',
            'line_cost' => '100.00',
        ]],
    ]);

    try {
        app(RecordSupplierPayment::class)->handle([
            'purchase_id' => $purchase->id,
            'amount' => '76.00',
            'paid_on' => '2026-12-22',
            'request_key' => 'overpay-payment',
        ]);
        $this->fail('Overpayment should be rejected');
    } catch (ValidationException) {
        expect(SupplierPayment::where('purchase_id', $purchase->id)->count())->toBe(1);
    }
});

test('full payment marks the purchase paid and repeated request key is idempotent', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create(['unit' => 'pcs']);
    $purchase = app(RecordPurchase::class)->handle([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-20',
        'paid_now' => '0',
        'request_key' => 'full-payment-purchase',
        'lines' => [[
            'product_id' => $product->id,
            'quantity' => '1.000',
            'line_cost' => '50.00',
        ]],
    ]);
    $data = [
        'purchase_id' => $purchase->id,
        'amount' => '50.00',
        'paid_on' => '2026-12-22',
        'request_key' => 'full-payment',
    ];

    $first = app(RecordSupplierPayment::class)->handle($data);
    $second = app(RecordSupplierPayment::class)->handle($data);
    $purchase->load('payments');
    $query = app(SupplierPayableQuery::class);

    expect($second->id)->toBe($first->id)
        ->and(SupplierPayment::where('purchase_id', $purchase->id)->count())->toBe(1)
        ->and($query->purchasePayable($purchase))->toBe('0.00')
        ->and($query->purchaseStatus($purchase))->toBe('paid');
});

test('an unpaid purchase past due is overdue and contributes to supplier payable', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create(['unit' => 'pcs']);
    $purchase = app(RecordPurchase::class)->handle([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-01',
        'due_on' => '2026-12-10',
        'paid_now' => '0',
        'request_key' => 'overdue-purchase',
        'lines' => [[
            'product_id' => $product->id,
            'quantity' => '1.000',
            'line_cost' => '75.00',
        ]],
    ]);

    $purchase->load('payments');
    $supplier->load('purchases.payments');
    $query = app(SupplierPayableQuery::class);

    expect($query->purchaseStatus($purchase))->toBe('overdue')
        ->and($query->purchasePayable($purchase))->toBe('75.00')
        ->and($query->supplierPayable($supplier))->toBe('75.00');
});
