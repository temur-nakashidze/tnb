<?php

use App\Actions\Appointments\CancelAppointment;
use App\Actions\Appointments\DeleteAppointment;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Client;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('cancel appointment sets status and keeps stock untouched', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create([
        'client_id' => $client->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'status' => 'scheduled',
        'final_charge' => '150.00',
        'currency' => 'EUR',
    ]);

    $before = StockMovement::count();

    $result = app(CancelAppointment::class)->handle($appointment, [
        'status' => 'cancelled',
        'cancellation_reason' => 'Client unavailable',
        'confirm' => true,
    ]);

    expect($result->status)->toBe('cancelled')
        ->and($result->cancellation_reason)->toBe('Client unavailable')
        ->and($result->cancelled_at)->not->toBeNull()
        ->and(StockMovement::count())->toBe($before);
});

test('cancel as no-show sets no_show status', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'status' => 'scheduled']);

    app(CancelAppointment::class)->handle($appointment, [
        'status' => 'no_show',
        'confirm' => true,
    ]);

    expect($appointment->fresh()->status)->toBe('no_show');
});

test('cancelling an appointment with completed services requires confirmation', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'status' => 'scheduled']);
    AppointmentService::factory()->create([
        'appointment_id' => $appointment->id,
        'completed_at' => '2026-12-25 10:15:00',
    ]);

    try {
        app(CancelAppointment::class)->handle($appointment, [
            'status' => 'cancelled',
            'confirm' => false,
        ]);
        $this->fail('Expected validation exception');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('confirm');
    }

    // With confirm = true it succeeds
    app(CancelAppointment::class)->handle($appointment, [
        'status' => 'cancelled',
        'confirm' => true,
    ]);
    expect($appointment->fresh()->status)->toBe('cancelled');
});

test('delete is refused when completed services exist', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'status' => 'scheduled']);
    AppointmentService::factory()->create([
        'appointment_id' => $appointment->id,
        'completed_at' => '2026-12-25 10:15:00',
    ]);

    try {
        app(DeleteAppointment::class)->handle($appointment, ['confirm' => true]);
        $this->fail('Expected validation exception');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('confirm');
    }

    expect($appointment->fresh()->deleted_at)->toBeNull();
});

test('delete removes appointment when no completed services', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'status' => 'scheduled']);

    app(DeleteAppointment::class)->handle($appointment, ['confirm' => true]);

    expect($appointment->fresh()->deleted_at)->not->toBeNull();
});

test('delete requires confirmation', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'status' => 'scheduled']);

    try {
        app(DeleteAppointment::class)->handle($appointment, ['confirm' => false]);
        $this->fail('Expected validation exception');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('confirm');
    }
});

test('cancelled-history page renders cancelled and no-show appointments', function () {
    $client = Client::factory()->create();
    Appointment::factory()->create(['client_id' => $client->id, 'status' => 'cancelled', 'cancelled_at' => '2026-12-25 10:00:00']);
    Appointment::factory()->create(['client_id' => $client->id, 'status' => 'no_show', 'cancelled_at' => '2026-12-25 11:00:00']);
    Appointment::factory()->create(['client_id' => $client->id, 'status' => 'scheduled']);

    Livewire::test('pages::appointments.cancelled-history')
        ->set('status', 'cancelled')
        ->assertOk()
        ->assertSee($client->name)
        ->assertSee('cancelled')
        ->assertDontSee('scheduled');
});
