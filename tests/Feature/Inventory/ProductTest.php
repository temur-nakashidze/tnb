<?php

use App\Actions\Inventory\RecordStockMovement;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use App\Queries\Inventory\InventoryQuery;
use App\Queries\Inventory\StockQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('inventory page renders product catalog and empty state', function () {
    Livewire::test('pages::inventory.index')
        ->assertOk()
        ->assertSee('No products found.');
});

test('a product can be created with a custom unit', function () {
    Livewire::test('pages::inventory.index')
        ->call('openProductModal')
        ->set('productForm.name', 'Custom serum')
        ->set('productForm.unit', 'custom')
        ->set('productForm.custom_unit', 'ampoule')
        ->set('productForm.min_stock', '2.500')
        ->set('productForm.is_active', true)
        ->call('saveProduct');

    $this->assertDatabaseHas('products', [
        'name' => 'Custom serum',
        'unit' => 'custom',
        'custom_unit' => 'ampoule',
        'min_stock' => 2.5,
    ]);
});

test('a product requires a name and custom unit when selected', function () {
    Livewire::test('pages::inventory.index')
        ->call('openProductModal')
        ->set('productForm.name', '')
        ->set('productForm.unit', 'custom')
        ->set('productForm.custom_unit', '')
        ->call('saveProduct')
        ->assertHasErrors([
            'productForm.name',
            'productForm.custom_unit',
        ]);
});

test('a product can be edited and soft deleted', function () {
    $product = Product::factory()->create([
        'name' => 'Original product',
        'unit' => 'pcs',
    ]);

    Livewire::test('pages::inventory.index')
        ->call('openProductModal', $product->id)
        ->set('productForm.name', 'Updated product')
        ->set('productForm.unit', 'ml')
        ->call('saveProduct')
        ->call('confirmProductDelete', $product->id)
        ->call('deleteProduct');

    $this->assertSoftDeleted('products', ['id' => $product->id]);
    expect(Product::withTrashed()->findOrFail($product->id)->name)->toBe('Updated product');
});

test('a product category can be created and updated', function () {
    Livewire::test('pages::inventory.index')
        ->call('openCategoryModal')
        ->set('categoryForm.name', 'Injectables')
        ->set('categoryForm.is_active', true)
        ->call('saveCategory');

    $category = ProductCategory::where('name', 'Injectables')->firstOrFail();

    Livewire::test('pages::inventory.index')
        ->call('openCategoryModal', $category->id)
        ->set('categoryForm.name', 'Aesthetic injectables')
        ->call('saveCategory');

    expect($category->fresh()->name)->toBe('Aesthetic injectables');
});

test('a stock adjustment creates a movement and sum is the current quantity', function () {
    $product = Product::factory()->create(['unit' => 'pcs', 'min_stock' => '2.000']);

    app(RecordStockMovement::class)->handle([
        'product_id' => $product->id,
        'type' => 'manual_increase',
        'quantity' => '5.000',
        'reason' => 'Opening stock',
        'occurred_at' => '2026-12-22 10:00:00',
        'request_key' => 'increase-test',
    ]);

    app(RecordStockMovement::class)->handle([
        'product_id' => $product->id,
        'type' => 'manual_decrease',
        'quantity' => '2.500',
        'reason' => 'Used',
        'occurred_at' => '2026-12-22 11:00:00',
        'request_key' => 'decrease-test',
    ]);

    expect(StockMovement::where('product_id', $product->id)->count())->toBe(2)
        ->and(app(StockQuery::class)->currentQuantity($product))->toBe('2.5');
});

test('negative stock is allowed and idempotent request keys create one movement', function () {
    $product = Product::factory()->create(['unit' => 'ml', 'min_stock' => '1.000']);
    $action = app(RecordStockMovement::class);
    $data = [
        'product_id' => $product->id,
        'type' => 'manual_decrease',
        'quantity' => '3.000',
        'reason' => 'Used',
        'occurred_at' => '2026-12-22 12:00:00',
        'request_key' => 'negative-idempotent',
    ];

    $first = $action->handle($data);
    $second = $action->handle($data);
    $stock = app(StockQuery::class)->quantityAndFlags($product);

    expect($second->id)->toBe($first->id)
        ->and(StockMovement::where('product_id', $product->id)->count())->toBe(1)
        ->and($stock['quantity'])->toBe('-3')
        ->and($stock['negative'])->toBeTrue()
        ->and($stock['low'])->toBeTrue();
});

test('a stock reversal must exactly reverse the same product once', function () {
    $product = Product::factory()->create(['unit' => 'pcs']);
    $otherProduct = Product::factory()->create(['unit' => 'pcs']);
    $original = app(RecordStockMovement::class)->handle([
        'product_id' => $product->id,
        'type' => 'manual_increase',
        'quantity' => '5.000',
        'reason' => 'Opening stock',
        'occurred_at' => '2026-12-22 10:00:00',
        'request_key' => 'reversal-original',
    ]);
    $action = app(RecordStockMovement::class);

    $reversal = [
        'product_id' => $product->id,
        'type' => 'correction',
        'quantity' => '-5.000',
        'reason' => 'Reverse opening stock',
        'occurred_at' => '2026-12-22 11:00:00',
        'reverses_id' => $original->id,
        'request_key' => 'reversal-invalid',
    ];

    expect(fn () => $action->handle([...$reversal, 'product_id' => $otherProduct->id]))
        ->toThrow(ValidationException::class);
    expect(fn () => $action->handle([...$reversal, 'quantity' => '-4.000']))
        ->toThrow(ValidationException::class);

    $action->handle([...$reversal, 'request_key' => 'reversal-valid']);
    expect(fn () => $action->handle([...$reversal, 'request_key' => 'reversal-duplicate']))
        ->toThrow(ValidationException::class);

    expect(StockMovement::count())->toBe(2);
});

test('the inventory UI records an adjustment and shows projected negative stock', function () {
    $product = Product::factory()->create([
        'name' => 'Vial',
        'unit' => 'vial',
        'min_stock' => '2.000',
    ]);

    Livewire::test('pages::inventory.index')
        ->call('openMovementModal', $product->id)
        ->set('movementForm.type', 'manual_decrease')
        ->set('movementForm.quantity', '3.000')
        ->set('movementForm.reason', 'Used in service')
        ->set('movementForm.occurred_at', '2026-12-22T12:00')
        ->call('saveMovement')
        ->assertSee('-3');

    expect(StockMovement::where('product_id', $product->id)->count())->toBe(1);
    expect(app(StockQuery::class)->quantityAndFlags($product)['negative'])->toBeTrue();
});

test('inventory overview renders warning metrics', function () {
    Product::factory()->create([
        'name' => 'Low product',
        'unit' => 'pcs',
        'min_stock' => '5.000',
        'is_active' => true,
    ]);

    Livewire::test('pages::inventory.index')
        ->assertSee('Low stock')
        ->assertSee('Negative stock')
        ->assertSee('Estimated stock value');

    $overview = app(InventoryQuery::class)->overview();

    expect($overview['active'])->toBeGreaterThanOrEqual(1)
        ->and($overview['low'])->toBeGreaterThanOrEqual(1);
});

test('product detail route renders real ledger and quantity', function () {
    $product = Product::factory()->create([
        'name' => 'Route product',
        'unit' => 'pcs',
        'min_stock' => '2.000',
    ]);

    app(RecordStockMovement::class)->handle([
        'product_id' => $product->id,
        'type' => 'manual_increase',
        'quantity' => '4.000',
        'reason' => 'Opening stock',
        'occurred_at' => '2026-12-22 10:00:00',
        'request_key' => 'route-detail-stock',
    ]);

    Livewire::test('pages::inventory.show', ['product' => $product])
        ->assertSee('Route product')
        ->assertSee('4')
        ->assertSee('Opening stock');
});
