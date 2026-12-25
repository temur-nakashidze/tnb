<?php

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('services page renders empty state', function () {
    Livewire::test('pages::services.index')
        ->assertOk()
        ->assertSee('No services found.');
});

test('a service category can be created and updated', function () {
    Livewire::test('pages::services.index')
        ->call('openCategoryModal')
        ->set('categoryForm.name', 'Fillers')
        ->set('categoryForm.position', 1)
        ->set('categoryForm.is_active', true)
        ->call('saveCategory');

    $category = ServiceCategory::where('name', 'Fillers')->firstOrFail();

    Livewire::test('pages::services.index')
        ->call('openCategoryModal', $category->id)
        ->set('categoryForm.name', 'Dermal fillers')
        ->call('saveCategory');

    expect($category->fresh()->name)->toBe('Dermal fillers');
});

test('a service can be created and edited', function () {
    $category = ServiceCategory::factory()->create(['name' => 'Injectables']);

    Livewire::test('pages::services.index')
        ->call('openServiceModal')
        ->set('serviceForm.service_category_id', $category->id)
        ->set('serviceForm.name', 'Lip filler')
        ->set('serviceForm.description', 'Lip procedure')
        ->set('serviceForm.default_price', '170.00')
        ->set('serviceForm.default_duration_min', 45)
        ->set('serviceForm.is_active', true)
        ->call('saveService');

    $service = Service::where('name', 'Lip filler')->firstOrFail();

    Livewire::test('pages::services.index')
        ->call('openServiceModal', $service->id)
        ->set('serviceForm.name', 'Updated lip filler')
        ->set('serviceForm.default_price', '190.00')
        ->call('saveService');

    expect($service->fresh()->name)->toBe('Updated lip filler')
        ->and($service->fresh()->default_price->amount())->toBe('190.00')
        ->and($service->fresh()->currency)->toBe('EUR');
});

test('service edit route opens the existing editor for that service', function () {
    $service = Service::factory()->create(['name' => 'Real service']);
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('services.edit', $service));

    $response->assertRedirect(route('services', ['edit' => $service->id]));

    $this->get(route('services', ['edit' => $service->id]))
        ->assertOk()
        ->assertSee(__('services.edit_service'))
        ->assertSee('Real service');
});

test('a service can be deactivated and reactivated', function () {
    $service = Service::factory()->create(['is_active' => true]);

    Livewire::test('pages::services.index')
        ->call('setServiceActive', $service->id, false);

    expect($service->fresh()->is_active)->toBeFalse();

    Livewire::test('pages::services.index')
        ->call('setServiceActive', $service->id, true);

    expect($service->fresh()->is_active)->toBeTrue();
});

test('service name and duration are required', function () {
    Livewire::test('pages::services.index')
        ->call('openServiceModal')
        ->set('serviceForm.name', '')
        ->set('serviceForm.default_price', '0')
        ->set('serviceForm.default_duration_min', -1)
        ->call('saveService')
        ->assertHasErrors([
            'serviceForm.name',
            'serviceForm.default_duration_min',
        ]);

    expect(Service::count())->toBe(0);
});
