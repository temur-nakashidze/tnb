<?php

namespace App\Actions\Appointments;

use App\Models\Appointment;
use App\Support\LocalTime;
use Illuminate\Support\Facades\DB;
use Zap\Facades\Zap;

class SyncAppointmentSchedule
{
    public function handle(Appointment $appointment, bool $remove = false): void
    {
        DB::transaction(function () use ($appointment, $remove): void {
            $appointment->appointmentSchedules()->delete();

            if ($remove || $appointment->status !== 'scheduled' || $appointment->trashed()) {
                return;
            }

            $startsAt = LocalTime::toLocal($appointment->starts_at);
            $endsAt = LocalTime::toLocal($appointment->ends_at);

            Zap::for($appointment)
                ->named("Appointment {$appointment->getKey()}")
                ->appointment()
                ->from($startsAt->toDateString())
                ->addPeriod($startsAt->format('H:i'), $endsAt->format('H:i'))
                ->allowOverlap()
                ->withMetadata(['appointment_id' => $appointment->getKey()])
                ->save();
        });
    }
}
