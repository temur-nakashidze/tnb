<?php

use App\Actions\Appointments\CreateAppointment;
use App\Models\Appointment;
use App\Models\AppointmentServiceMaterial;
use App\Models\Client;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMaterial;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('an appointment can be created with multiple services and snapshots', function () {
    $client = Client::factory()->create();
    $category = ServiceCategory::factory()->create();
    $service1 = Service::factory()->create([
        'service_category_id' => $category->id,
        'name' => 'Lip Filler',
        'default_price' => '170.00',
        'default_duration_min' => 45,
    ]);
    $service2 = Service::factory()->create([
        'service_category_id' => $category->id,
        'name' => 'Botox',
        'default_price' => '200.00',
        'default_duration_min' => 30,
    ]);

    $appointment = app(CreateAppointment::class)->handle([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 11:15:00',
        'final_charge' => '370.00',
        'currency' => 'EUR',
        'notes' => 'Test appointment',
        'services' => [
            [
                'service_id' => $service1->id,
                'agreed_price' => '170.00',
                'position' => 0,
            ],
            [
                'service_id' => $service2->id,
                'agreed_price' => '200.00',
                'position' => 1,
            ],
        ],
    ]);

    expect($appointment->client_id)->toBe($client->id)
        ->and($appointment->status)->toBe('scheduled')
        ->and($appointment->final_charge->amount())->toBe('370.00')
        ->and($appointment->services)->toHaveCount(2);

    $svc1 = $appointment->services()->where('service_id', $service1->id)->firstOrFail();
    expect($svc1->name_snapshot)->toBe('Lip Filler')
        ->and($svc1->list_price_snapshot->amount())->toBe('170.00')
        ->and($svc1->agreed_price->amount())->toBe('170.00')
        ->and($svc1->duration_min_snapshot)->toBe(45);
});

test('appointment creation rejects currencies outside the v1 currency', function () {
    $client = Client::factory()->create();
    $service = Service::factory()->create();

    expect(fn () => app(CreateAppointment::class)->handle([
        'client_id' => $client->id,
        'starts_at' => '2026-12-26 10:00:00',
        'ends_at' => '2026-12-26 10:30:00',
        'currency' => 'USD',
        'services' => [['service_id' => $service->id]],
    ]))->toThrow(ValidationException::class);

    expect(Appointment::count())->toBe(0);
});

test('final charge defaults to sum of price snapshots', function () {
    $client = Client::factory()->create();
    $service = Service::factory()->create(['default_price' => '150.00', 'default_duration_min' => 30]);

    $appointment = app(CreateAppointment::class)->handle([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'currency' => 'EUR',
        'services' => [
            ['service_id' => $service->id, 'position' => 0],
        ],
    ]);

    expect($appointment->final_charge->amount())->toBe('150.00');
});

test('service snapshots survive catalogue price edits', function () {
    $client = Client::factory()->create();
    $service = Service::factory()->create(['default_price' => '150.00', 'default_duration_min' => 30]);

    $appointment = app(CreateAppointment::class)->handle([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'currency' => 'EUR',
        'services' => [
            ['service_id' => $service->id, 'position' => 0],
        ],
    ]);

    $service->update(['default_price' => '999.00']);

    $svc = $appointment->services()->firstOrFail();
    expect($svc->list_price_snapshot->amount())->toBe('150.00')
        ->and($svc->name_snapshot)->toBe($service->fresh()->name);
});

test('no stock movement is created when booking an appointment', function () {
    $client = Client::factory()->create();
    $product = Product::factory()->create(['unit' => 'pcs']);
    $service = Service::factory()->create(['default_price' => '150.00', 'default_duration_min' => 30]);
    ServiceMaterial::factory()->create([
        'service_id' => $service->id,
        'product_id' => $product->id,
        'default_quantity' => '1.000',
    ]);

    StockMovement::query()->delete();

    app(CreateAppointment::class)->handle([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'currency' => 'EUR',
        'services' => [
            ['service_id' => $service->id, 'position' => 0],
        ],
    ]);

    expect(StockMovement::count())->toBe(0);
});

test('planned materials are snapshotted on appointment services', function () {
    $client = Client::factory()->create();
    $product = Product::factory()->create(['unit' => 'ml']);
    $service = Service::factory()->create(['default_price' => '150.00', 'default_duration_min' => 30]);
    ServiceMaterial::factory()->create([
        'service_id' => $service->id,
        'product_id' => $product->id,
        'default_quantity' => '2.500',
    ]);

    $appointment = app(CreateAppointment::class)->handle([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'currency' => 'EUR',
        'services' => [
            ['service_id' => $service->id, 'position' => 0],
        ],
    ]);

    $material = AppointmentServiceMaterial::query()->firstOrFail();
    expect($material->product_id)->toBe($product->id)
        ->and($material->planned_quantity)->toBe('2.500')
        ->and($material->unit_snapshot)->toBe('ml');
});

test('livewire create-appointment modal renders and saves via action', function () {
    $client = Client::factory()->create();
    $service = Service::factory()->create(['default_price' => '150.00', 'default_duration_min' => 30]);

    Livewire::test('appointments.create-appointment-modal')
        ->call('open')
        ->set('selectedClientId', $client->id)
        ->set('date', '2026-12-25')
        ->set('startTime', '10:00')
        ->set('endTime', '10:30')
        ->call('addService', $service->id)
        ->call('save');

    expect(Appointment::count())->toBe(1);
    $appointment = Appointment::first();
    expect($appointment->final_charge->amount())->toBe('150.00')
        ->and($appointment->services)->toHaveCount(1);
});
