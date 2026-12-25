<?php

use App\Actions\Appointments\SyncAppointmentSchedule;
use App\Models\Appointment;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('scheduled appointment sync creates one localized Zap schedule and updates it', function () {
    $appointment = Appointment::factory()->create([
        'client_id' => Client::factory()->create()->id,
        'starts_at' => '2026-12-25 10:00:00',
        'ends_at' => '2026-12-25 10:30:00',
        'status' => 'scheduled',
    ]);
    $sync = app(SyncAppointmentSchedule::class);

    $sync->handle($appointment);

    $schedule = $appointment->appointmentSchedules()->with('periods')->firstOrFail();
    $period = $schedule->periods->firstOrFail();

    expect($appointment->appointmentSchedules()->count())->toBe(1)
        ->and($schedule->metadata['appointment_id'])->toBe($appointment->id)
        ->and($period->date->toDateString())->toBe('2026-12-25')
        ->and($period->start_time)->toBe('14:00')
        ->and($period->end_time)->toBe('14:30');

    $appointment->update([
        'starts_at' => '2026-12-26 11:00:00',
        'ends_at' => '2026-12-26 11:45:00',
    ]);
    $sync->handle($appointment->fresh());

    $updatedPeriod = $appointment->appointmentSchedules()->with('periods')->firstOrFail()->periods->firstOrFail();
    expect($appointment->appointmentSchedules()->count())->toBe(1)
        ->and($updatedPeriod->date->toDateString())->toBe('2026-12-26')
        ->and($updatedPeriod->start_time)->toBe('15:00')
        ->and($updatedPeriod->end_time)->toBe('15:45');
});

test('appointment schedule sync removes schedules for non-scheduled or deleted appointments', function () {
    $appointment = Appointment::factory()->create([
        'client_id' => Client::factory()->create()->id,
        'status' => 'scheduled',
    ]);
    $sync = app(SyncAppointmentSchedule::class);
    $sync->handle($appointment);

    $appointment->update(['status' => 'cancelled']);
    $sync->handle($appointment->fresh());
    expect($appointment->appointmentSchedules()->count())->toBe(0);

    $appointment->update(['status' => 'scheduled']);
    $sync->handle($appointment->fresh());
    expect($appointment->appointmentSchedules()->count())->toBe(1);

    $sync->handle($appointment->fresh(), remove: true);
    expect($appointment->appointmentSchedules()->count())->toBe(0);
});
