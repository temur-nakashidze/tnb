<?php

use App\Livewire\Forms\ExpenseEntryForm;
use App\Livewire\Forms\ProductEntryForm;
use App\Livewire\Forms\ServiceEntryForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('inventory product form uses a Livewire form object', function () {
    $component = Livewire::test('pages::inventory.index')->instance();

    expect($component->productForm)->toBeInstanceOf(ProductEntryForm::class);
});

test('service form uses a Livewire form object', function () {
    $component = Livewire::test('pages::services.index')->instance();

    expect($component->serviceForm)->toBeInstanceOf(ServiceEntryForm::class);
});

test('expense form uses a Livewire form object', function () {
    $component = Livewire::test('pages::expenses.index')->instance();

    expect($component->expenseForm)->toBeInstanceOf(ExpenseEntryForm::class);
});
