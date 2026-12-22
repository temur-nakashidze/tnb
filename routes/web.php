<?php

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');
    Route::redirect('/', '/dashboard')->name('home');
    Route::livewire('dashboard', 'pages::dashboard.index')->name('dashboard');
    Route::prefix('clients')->name('clients.')->group(function () {
        Route::livewire('/', 'pages::clients.index')->name('index');
        Route::livewire('1', 'pages::clients.client-profile')->name('show');
        Route::livewire('debts', 'pages::clients.debts')->name('debts');
    });
    Route::prefix('services')->name('services.')->group(function () {
        Route::livewire('/', 'pages::services.index')->name('index');
        Route::livewire('1', 'pages::services.show')->name('show');
        Route::livewire('1/edit', 'pages::services.edit')->name('edit');
    });
    Route::livewire('appointments', 'pages::appointments.index')->name('appointments.index');
    Route::livewire('appointments/1', 'pages::appointments.show')->name('appointments.show');
    Route::livewire('services', 'pages::services.index')->name('services');
    Route::livewire('inventory', 'pages::inventory.index')->name('inventory.index');
    Route::livewire('inventory/1', 'pages::inventory.show')->name('inventory.show');
    Route::livewire('purchases', 'pages::purchases.index')->name('purchases.index');
    Route::livewire('suppliers', 'pages::suppliers.index')->name('suppliers.index');
    Route::livewire('finances', 'pages::finances.index')->name('finances.index');
    Route::livewire('reports', 'pages::reports.index')->name('reports');
});

require __DIR__.'/settings.php';
