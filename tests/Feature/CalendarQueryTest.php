<?php

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Queries\Calendar\CalendarQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('calendar query returns appointments as events', function () {
    $client = Client::factory()->create();
    $category = ServiceCategory::factory()->create();
    $service = Service::factory()->create([
        'service_category_id' => $category->id,
        'default_price' => '150.00',
        'default_duration_min' => 30,
    ]);

    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'status' => 'scheduled',
        'final_charge' => '150.00',
        'currency' => 'EUR',
    ]);

    $events = app(CalendarQuery::class)->events(
        '2026-12-25',
        '2026-12-25',
        'all',
    );

    expect($events)->toHaveCount(1)
        ->and($events[0]['id'])->toBe($appointment->id)
        ->and($events[0]['title'])->toBe($client->name)
        ->and($events[0]['start'])->toBe('2026-12-25T10:00:00.000000Z')
        ->and($events[0]['extendedProps']['status'])->toBe('scheduled');
});

test('calendar query filters by status', function () {
    $client = Client::factory()->create();
    Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'status' => 'scheduled',
        'final_charge' => '150.00',
        'currency' => 'EUR',
    ]);
    Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 14:00:00',
        'ends_at' => '2026-12-25 14:30:00',
        'status' => 'completed',
        'final_charge' => '200.00',
        'currency' => 'EUR',
    ]);

    $scheduled = app(CalendarQuery::class)->events('2026-12-25', '2026-12-25', 'scheduled');
    $completed = app(CalendarQuery::class)->events('2026-12-25', '2026-12-25', 'completed');

    expect($scheduled)->toHaveCount(1)
        ->and($completed)->toHaveCount(1);
});

test('calendar query hides cancelled appointments by default', function () {
    $client = Client::factory()->create();
    Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'status' => 'cancelled',
        'final_charge' => '150.00',
        'currency' => 'EUR',
    ]);
    Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 14:00:00',
        'ends_at' => '2026-12-25 14:30:00',
        'status' => 'scheduled',
        'final_charge' => '200.00',
        'currency' => 'EUR',
    ]);

    $events = app(CalendarQuery::class)->events('2026-12-25', '2026-12-25', 'all');

    expect($events)->toHaveCount(1)
        ->and($events[0]['extendedProps']['status'])->toBe('scheduled');
});
