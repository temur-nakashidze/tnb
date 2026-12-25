<?php

use App\Actions\Services\UpdateServiceMaterials;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceMaterial;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use App\Queries\Services\ServiceMaterialCostQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('a service can have multiple materials', function () {
    $service = Service::factory()->create();
    $first = Product::factory()->create(['name' => 'Filler', 'unit' => 'pcs']);
    $second = Product::factory()->create(['name' => 'Needle', 'unit' => 'pcs']);

    app(UpdateServiceMaterials::class)->handle($service, [
        ['product_id' => $first->id, 'default_quantity' => '1.000'],
        ['product_id' => $second->id, 'default_quantity' => '2.000'],
    ]);

    expect($service->materials()->count())->toBe(2)
        ->and($service->materials()->where('product_id', $first->id)->value('default_quantity'))->toBe('1.000')
        ->and($service->materials()->where('product_id', $second->id)->value('default_quantity'))->toBe('2.000');
});

test('the same product can be used by several services with different quantities', function () {
    $product = Product::factory()->create(['unit' => 'ml']);
    $first = Service::factory()->create(['name' => 'First']);
    $second = Service::factory()->create(['name' => 'Second']);
    $action = app(UpdateServiceMaterials::class);

    $action->handle($first, [
        ['product_id' => $product->id, 'default_quantity' => '1.500'],
    ]);
    $action->handle($second, [
        ['product_id' => $product->id, 'default_quantity' => '0.250'],
    ]);

    expect(ServiceMaterial::where('product_id', $product->id)->count())->toBe(2)
        ->and($first->materials()->firstOrFail()->default_quantity)->toBe('1.500')
        ->and($second->materials()->firstOrFail()->default_quantity)->toBe('0.250');
});

test('duplicate product material rows are rejected', function () {
    $service = Service::factory()->create();
    $product = Product::factory()->create(['unit' => 'pcs']);

    try {
        app(UpdateServiceMaterials::class)->handle($service, [
            ['product_id' => $product->id, 'default_quantity' => '1.000'],
            ['product_id' => $product->id, 'default_quantity' => '2.000'],
        ]);
        $this->fail('Duplicate material should be rejected');
    } catch (ValidationException) {
        expect(ServiceMaterial::where('service_id', $service->id)->count())->toBe(0);
    }
});

test('material estimate uses known cost and reports unknown when no cost exists', function () {
    $known = Product::factory()->create(['unit' => 'pcs']);
    $unknown = Product::factory()->create(['unit' => 'ml']);
    $service = Service::factory()->create();

    $movement = StockMovement::create([
        'product_id' => $known->id,
        'quantity' => '10.000',
        'unit' => 'pcs',
        'type' => 'purchase',
        'occurred_at' => '2026-12-22 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'known-material-cost',
    ]);
    StockCostLayer::create([
        'product_id' => $known->id,
        'stock_movement_id' => $movement->id,
        'received_quantity' => '10.000',
        'unit_cost' => '12.500000',
        'currency' => 'EUR',
        'received_at' => '2026-12-22 10:00:00',
    ]);

    app(UpdateServiceMaterials::class)->handle($service, [
        ['product_id' => $known->id, 'default_quantity' => '2.000'],
        ['product_id' => $unknown->id, 'default_quantity' => '1.000'],
    ]);

    $estimate = app(ServiceMaterialCostQuery::class)->estimate($service);

    expect($estimate['unknown'])->toBeTrue()
        ->and($estimate['total'])->toBe('25')
        ->and($estimate['rows'][0]['cost'])->toBe('25')
        ->and($estimate['rows'][1]['cost'])->toBeNull();
});
