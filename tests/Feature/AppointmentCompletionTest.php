<?php

use App\Actions\Appointments\CompleteService;
use App\Actions\Appointments\CreateAppointment;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AppointmentServiceMaterial;
use App\Models\Client;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceConsumption;
use App\Models\ServiceMaterial;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('completing a service creates consumption and stock movement with actual quantity', function () {
    $client = Client::factory()->create();
    $category = ServiceCategory::factory()->create();
    $service = Service::factory()->create([
        'service_category_id' => $category->id,
        'default_price' => '150.00',
        'default_duration_min' => 30,
    ]);
    $product = Product::factory()->create(['unit' => 'pcs']);
    ServiceMaterial::factory()->create([
        'service_id' => $service->id,
        'product_id' => $product->id,
        'default_quantity' => '1.000',
    ]);

    $appointment = Appointment::factory()->create(['client_id' => $client->id]);
    $appointmentService = AppointmentService::factory()->create([
        'appointment_id' => $appointment->id,
        'service_id' => $service->id,
        'name_snapshot' => $service->name,
        'list_price_snapshot' => $service->default_price,
        'duration_min_snapshot' => $service->default_duration_min,
    ]);
    AppointmentServiceMaterial::factory()->create([
        'appointment_service_id' => $appointmentService->id,
        'product_id' => $product->id,
        'planned_quantity' => '1.000',
        'unit_snapshot' => 'pcs',
    ]);

    StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '10.000',
        'unit' => 'pcs',
        'type' => 'purchase',
        'occurred_at' => '2026-12-22 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'stock-for-completion',
    ]);

    app(CompleteService::class)->handle([
        'appointment_service_id' => $appointmentService->id,
        'occurred_at' => '2026-12-25 10:30:00',
        'request_key' => 'completion-test-1',
        'materials' => [
            [
                'product_id' => $product->id,
                'quantity' => '2.500',
                'unit' => 'pcs',
            ],
        ],
    ]);

    $consumption = ServiceConsumption::query()->firstOrFail();
    expect($consumption->quantity)->toBe('2.500')
        ->and($consumption->appointment_service_id)->toBe($appointmentService->id)
        ->and($appointmentService->fresh()->completed_at)->not->toBeNull();

    $movement = StockMovement::query()->where('request_key', 'completion-test-1-material-'.$product->id)->firstOrFail();
    expect($movement->quantity)->toBe('-2.500')
        ->and($movement->type)->toBe('service_consumption');
});

test('completion recalculates appointment status to completed when all services done', function () {
    $client = Client::factory()->create();
    $category = ServiceCategory::factory()->create();
    $service1 = Service::factory()->create(['service_category_id' => $category->id, 'default_price' => '100.00', 'default_duration_min' => 30]);
    $service2 = Service::factory()->create(['service_category_id' => $category->id, 'default_price' => '100.00', 'default_duration_min' => 30]);
    $product = Product::factory()->create(['unit' => 'pcs']);

    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'status' => 'scheduled']);
    $svc1 = AppointmentService::factory()->create(['appointment_id' => $appointment->id, 'service_id' => $service1->id, 'completed_at' => null]);
    $svc2 = AppointmentService::factory()->create(['appointment_id' => $appointment->id, 'service_id' => $service2->id, 'completed_at' => null]);

    StockMovement::create([
        'product_id' => $product->id,
        'quantity' => '10.000',
        'unit' => 'pcs',
        'type' => 'purchase',
        'occurred_at' => '2026-12-22 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'stock-for-completion-2',
    ]);

    app(CompleteService::class)->handle([
        'appointment_service_id' => $svc1->id,
        'occurred_at' => '2026-12-25 10:30:00',
        'request_key' => 'completion-test-2-1',
        'materials' => [['product_id' => $product->id, 'quantity' => '1.000', 'unit' => 'pcs']],
    ]);

    expect($appointment->fresh()->status)->toBe('scheduled');

    app(CompleteService::class)->handle([
        'appointment_service_id' => $svc2->id,
        'occurred_at' => '2026-12-25 11:00:00',
        'request_key' => 'completion-test-2-2',
        'materials' => [['product_id' => $product->id, 'quantity' => '1.000', 'unit' => 'pcs']],
    ]);

    expect($appointment->fresh()->status)->toBe('completed');
});

test('completing an already completed service is a safe no-op', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id]);
    $appointmentService = AppointmentService::factory()->create([
        'appointment_id' => $appointment->id,
        'completed_at' => '2026-12-25 10:00:00',
    ]);

    $before = StockMovement::count();

    app(CompleteService::class)->handle([
        'appointment_service_id' => $appointmentService->id,
        'occurred_at' => '2026-12-25 11:00:00',
        'request_key' => 'completion-noop',
        'materials' => [],
    ]);

    expect(StockMovement::count())->toBe($before);
    expect($appointmentService->fresh()->completed_at)->not->toBeNull();
});

test('negative stock is allowed when completing without enough stock', function () {
    $client = Client::factory()->create();
    $category = ServiceCategory::factory()->create();
    $service = Service::factory()->create(['service_category_id' => $category->id, 'default_price' => '100.00', 'default_duration_min' => 30]);
    $product = Product::factory()->create(['unit' => 'ml']);

    $appointment = Appointment::factory()->create(['client_id' => $client->id]);
    $appointmentService = AppointmentService::factory()->create([
        'appointment_id' => $appointment->id,
        'service_id' => $service->id,
    ]);

    app(CompleteService::class)->handle([
        'appointment_service_id' => $appointmentService->id,
        'occurred_at' => '2026-12-25 10:30:00',
        'request_key' => 'completion-negative-stock',
        'materials' => [['product_id' => $product->id, 'quantity' => '5.000', 'unit' => 'ml']],
    ]);

    expect(ServiceConsumption::count())->toBe(1);
    $movement = StockMovement::query()->where('type', 'service_consumption')->firstOrFail();
    expect($movement->quantity)->toBe('-5.000');
});

test('extra products not in the planned recipe can be consumed at completion', function () {
    $client = Client::factory()->create();
    $category = ServiceCategory::factory()->create();
    $service = Service::factory()->create(['service_category_id' => $category->id, 'default_price' => '100.00', 'default_duration_min' => 30]);
    $planned = Product::factory()->create(['unit' => 'pcs']);
    $extra = Product::factory()->create(['unit' => 'ml']);

    $appointment = Appointment::factory()->create(['client_id' => $client->id]);
    $appointmentService = AppointmentService::factory()->create([
        'appointment_id' => $appointment->id,
        'service_id' => $service->id,
    ]);
    // Only $planned is in the recipe; $extra is an extra product not planned.
    AppointmentServiceMaterial::factory()->create([
        'appointment_service_id' => $appointmentService->id,
        'product_id' => $planned->id,
        'planned_quantity' => '1.000',
        'unit_snapshot' => 'pcs',
    ]);

    StockMovement::create([
        'product_id' => $extra->id,
        'quantity' => '10.000',
        'unit' => 'ml',
        'type' => 'purchase',
        'occurred_at' => '2026-12-22 10:00:00',
        'reason' => 'Purchase',
        'request_key' => 'extra-product-stock',
    ]);

    app(CompleteService::class)->handle([
        'appointment_service_id' => $appointmentService->id,
        'occurred_at' => '2026-12-25 10:30:00',
        'request_key' => 'completion-extra-product',
        'materials' => [
            ['product_id' => $planned->id, 'quantity' => '1.000', 'unit' => 'pcs'],
            ['product_id' => $extra->id, 'quantity' => '2.000', 'unit' => 'ml'],
        ],
    ]);

    expect(ServiceConsumption::where('product_id', $extra->id)->count())->toBe(1);
    $movement = StockMovement::query()->where('request_key', 'completion-extra-product-material-'.$extra->id)->firstOrFail();
    expect($movement->quantity)->toBe('-2.000')
        ->and($movement->type)->toBe('service_consumption');
});

test('final charge can be reduced below the sum of service price snapshots', function () {
    $client = Client::factory()->create();
    $category = ServiceCategory::factory()->create();
    $service = Service::factory()->create([
        'service_category_id' => $category->id,
        'name' => 'Lip Filler',
        'default_price' => '170.00',
        'default_duration_min' => 45,
    ]);

    $appointment = app(CreateAppointment::class)->handle([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:45:00',
        'final_charge' => '150.00',
        'currency' => 'EUR',
        'services' => [
            ['service_id' => $service->id, 'agreed_price' => '170.00', 'position' => 0],
        ],
    ]);

    expect($appointment->final_charge->amount())->toBe('150.00')
        ->and($appointment->services()->firstOrFail()->list_price_snapshot->amount())->toBe('170.00');
});
