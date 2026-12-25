<?php

use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('supplier page renders empty state', function () {
    Livewire::test('pages::suppliers.index')
        ->assertOk()
        ->assertSee('No suppliers found.');
});

test('a supplier can be created and searched', function () {
    Livewire::test('pages::suppliers.index')
        ->call('openSupplierModal')
        ->set('supplierForm.name', 'Medical Supply Co')
        ->set('supplierForm.contact_person', 'Alex')
        ->set('supplierForm.phone', '+995 555 123456')
        ->set('supplierForm.email', 'orders@example.com')
        ->set('supplierForm.address', 'Tbilisi')
        ->set('supplierForm.notes', 'Main supplier')
        ->set('supplierForm.is_active', true)
        ->call('saveSupplier')
        ->assertSee('Medical Supply Co');

    $this->assertDatabaseHas('suppliers', [
        'name' => 'Medical Supply Co',
        'email' => 'orders@example.com',
        'is_active' => true,
    ]);

    Livewire::test('pages::suppliers.index')
        ->set('search', 'Alex')
        ->assertSee('Medical Supply Co');
});

test('supplier name is required', function () {
    Livewire::test('pages::suppliers.index')
        ->call('openSupplierModal')
        ->set('supplierForm.name', '')
        ->call('saveSupplier')
        ->assertHasErrors(['supplierForm.name']);

    expect(Supplier::count())->toBe(0);
});

test('a supplier can be updated and soft deleted', function () {
    $supplier = Supplier::factory()->create([
        'name' => 'Original Supplier',
        'email' => 'original@example.com',
    ]);

    Livewire::test('pages::suppliers.index')
        ->call('openSupplierModal', $supplier->id)
        ->set('supplierForm.name', 'Updated Supplier')
        ->set('supplierForm.email', 'updated@example.com')
        ->call('saveSupplier')
        ->call('confirmSupplierDelete', $supplier->id)
        ->call('deleteSupplier');

    $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);
    expect(Supplier::withTrashed()->findOrFail($supplier->id)->name)->toBe('Updated Supplier');
});
