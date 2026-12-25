<?php

use App\Http\Controllers\ClientPhotoController;
use App\Http\Controllers\LocaleController;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');
    Route::redirect('/', '/dashboard')->name('home');
    Route::livewire('dashboard', 'pages::dashboard.index')->name('dashboard');
    Route::prefix('clients')->name('clients.')->group(function () {
        Route::livewire('/', 'pages::clients.index')->name('index');
        Route::get('{client}/photos/{photo}/download', [ClientPhotoController::class, 'show'])->name('photos.download');
        Route::livewire('{client}', 'pages::clients.client-profile')->name('show');
        Route::livewire('debts', 'pages::clients.debts')->name('debts');
    });
    Route::prefix('services')->name('services.')->group(function () {
        Route::livewire('/', 'pages::services.index')->name('index');
        Route::livewire('{service}', 'pages::services.show')->whereNumber('service')->name('show');
        Route::get('{service}/edit', function (Service $service): RedirectResponse {
            return to_route('services', ['edit' => $service->id]);
        })->whereNumber('service')->name('edit');
    });
    Route::livewire('appointments', 'pages::appointments.index')->name('appointments.index');
    Route::livewire('appointments/{appointment}', 'pages::appointments.show')->whereNumber('appointment')->name('appointments.show');
    Route::livewire('appointments/cancelled-history', 'pages::appointments.cancelled-history')->name('appointments.cancelled-history');
    Route::livewire('services', 'pages::services.index')->name('services');
    Route::livewire('inventory', 'pages::inventory.index')->name('inventory.index');
    Route::livewire('inventory/{product}', 'pages::inventory.show')->name('inventory.show');
    Route::livewire('purchases', 'pages::purchases.index')->name('purchases.index');
    Route::livewire('expenses', 'pages::expenses.index')->name('expenses.index');
    Route::livewire('suppliers', 'pages::suppliers.index')->name('suppliers.index');
    Route::livewire('finances', 'pages::finances.index')->name('finances.index');
    Route::livewire('reports', 'pages::reports.index')->name('reports');
});

require __DIR__.'/settings.php';
