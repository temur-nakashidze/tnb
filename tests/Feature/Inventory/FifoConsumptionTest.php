<?php

use App\Actions\Inventory\ConsumeStock;
use App\Models\Product;
use App\Models\StockCostAllocation;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('consumption allocates FIFO costs in stable received order', function () {
    $product = Product::factory()->create(['unit' => 'pcs']);

    $firstMovement = StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '2.000',
        'unit' => 'pcs',
        'type' => 'purchase',
        'occurred_at' => '2026-12-20 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'fifo-first',
    ]);
    StockCostLayer::create([
        'product_id' => $product->id,
        'stock_movement_id' => $firstMovement->id,
        'received_quantity' => '2.000',
        'unit_cost' => '10.000000',
        'currency' => 'EUR',
        'received_at' => '2026-12-20 10:00:00',
    ]);

    $secondMovement = StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '2.000',
        'unit' => 'pcs',
        'type' => 'purchase',
        'occurred_at' => '2026-12-21 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'fifo-second',
    ]);
    StockCostLayer::create([
        'product_id' => $product->id,
        'stock_movement_id' => $secondMovement->id,
        'received_quantity' => '2.000',
        'unit_cost' => '20.000000',
        'currency' => 'EUR',
        'received_at' => '2026-12-21 10:00:00',
    ]);

    $result = app(ConsumeStock::class)->handle([
        'product_id' => $product->id,
        'quantity' => '3.000',
        'occurred_at' => '2026-12-22 10:00:00',
        'request_key' => 'fifo-consume',
        'reason' => 'Service consumption',
    ]);

    expect($result['cost_incomplete'])->toBeFalse()
        ->and($result['cost_total'])->toBe('40')
        ->and($result['allocations']->count())->toBe(2)
        ->and($result['allocations'][0]->quantity)->toBe('2.000')
        ->and($result['allocations'][0]->unit_cost->amount())->toBe('10.000000')
        ->and($result['allocations'][1]->quantity)->toBe('1.000')
        ->and($result['allocations'][1]->unit_cost->amount())->toBe('20.000000');
});

test('partial allocation is marked incomplete and negative stock is allowed', function () {
    $product = Product::factory()->create(['unit' => 'ml']);
    $movement = StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '2.000',
        'unit' => 'ml',
        'type' => 'purchase',
        'occurred_at' => '2026-12-20 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'partial-first',
    ]);
    StockCostLayer::create([
        'product_id' => $product->id,
        'stock_movement_id' => $movement->id,
        'received_quantity' => '2.000',
        'unit_cost' => '8.000000',
        'currency' => 'EUR',
        'received_at' => '2026-12-20 10:00:00',
    ]);

    $result = app(ConsumeStock::class)->handle([
        'product_id' => $product->id,
        'quantity' => '5.000',
        'occurred_at' => '2026-12-22 10:00:00',
        'request_key' => 'partial-consume',
    ]);

    expect($result['movement']->quantity)->toBe('-5.000')
        ->and($result['cost_incomplete'])->toBeTrue()
        ->and($result['cost_total'])->toBe('16')
        ->and(StockCostAllocation::count())->toBe(1);
});

test('repeat consumption request returns the original movement and allocations', function () {
    $product = Product::factory()->create(['unit' => 'pcs']);
    $data = [
        'product_id' => $product->id,
        'quantity' => '1.000',
        'occurred_at' => '2026-12-22 10:00:00',
        'request_key' => 'idempotent-consume',
    ];

    $first = app(ConsumeStock::class)->handle($data);
    $second = app(ConsumeStock::class)->handle($data);

    expect($second['movement']->id)->toBe($first['movement']->id)
        ->and(StockMovement::where('request_key', 'idempotent-consume')->count())->toBe(1);
});
