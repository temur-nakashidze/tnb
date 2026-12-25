<?php

use App\Actions\Appointments\UpdateAppointment;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Client;
use App\Support\LocalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('an appointment can be edited: date, time and final charge', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'final_charge' => '150.00',
        'currency' => 'EUR',
        'notes' => 'Original notes',
    ]);

    app(UpdateAppointment::class)->handle($appointment, [
        'starts_at' => '2026-12-26 11:00:00',
        'ends_at' => '2026-12-26 11:45:00',
        'final_charge' => '180.00',
        'currency' => 'EUR',
        'notes' => 'Updated notes',
        'status' => 'scheduled',
        'services' => [],
    ]);

    $storedStart = $appointment->fresh()->starts_at;

    expect($storedStart->format('Y-m-d H:i'))->toBe('2026-12-26 07:00')
        ->and(LocalTime::toLocal($storedStart)->format('Y-m-d H:i'))->toBe('2026-12-26 11:00')
        ->and($appointment->fresh()->final_charge->amount())->toBe('180.00')
        ->and($appointment->fresh()->notes)->toBe('Updated notes');
});

test('appointment updates reject currencies outside the v1 currency', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'final_charge' => '150.00',
        'currency' => 'EUR',
    ]);

    expect(fn () => app(UpdateAppointment::class)->handle($appointment, [
        'starts_at' => '2026-12-26 11:00:00',
        'ends_at' => '2026-12-26 11:30:00',
        'final_charge' => '150.00',
        'currency' => 'USD',
        'status' => 'scheduled',
        'services' => [],
    ]))->toThrow(ValidationException::class);

    expect($appointment->fresh()->currency)->toBe('EUR');
});

test('a completed service is locked and cannot be edited', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'status' => 'scheduled',
        'final_charge' => '150.00',
        'currency' => 'EUR',
    ]);
    $service = AppointmentService::factory()->create([
        'appointment_id' => $appointment->id,
        'name_snapshot' => 'Lip Filler',
        'list_price_snapshot' => '150.00',
        'agreed_price' => '150.00',
        'completed_at' => '2026-12-25 10:15:00',
    ]);

    try {
        app(UpdateAppointment::class)->handle($appointment, [
            'starts_at' => '2026-12-26 11:00:00',
            'ends_at' => '2026-12-26 11:45:00',
            'final_charge' => '150.00',
            'currency' => 'EUR',
            'status' => 'completed',
            'services' => [
                [
                    'id' => $service->id,
                    'agreed_price' => '200.00',
                    'position' => 0,
                ],
            ],
        ]);
        $this->fail('Expected validation exception for completed service');
    } catch (ValidationException $e) {
        expect($service->fresh()->agreed_price->amount())->toBe('150.00');
    }
});

test('the show page renders appointment details', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'status' => 'scheduled',
        'final_charge' => '150.00',
        'currency' => 'EUR',
        'notes' => 'Visit notes',
    ]);

    Livewire::test('pages::appointments.show', ['appointment' => $appointment])
        ->assertOk()
        ->assertSee($client->name)
        ->assertSee('150.00')
        ->assertSee('scheduled');
});
