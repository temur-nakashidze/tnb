<?php

namespace App\Actions\Appointments;

use App\Models\Appointment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DeleteAppointment
{
    public function handle(Appointment $appointment, array $data): void
    {
        $validated = Validator::make($data, [
            'confirm' => ['required', 'boolean'],
        ])->validate();

        if (! $validated['confirm']) {
            throw ValidationException::withMessages([
                'confirm' => __('appointments.confirm_delete'),
            ]);
        }

        $hasCompletedServices = $appointment->services()->whereNotNull('completed_at')->exists();

        if ($hasCompletedServices) {
            throw ValidationException::withMessages([
                'confirm' => __('appointments.delete_refused_completed_services'),
            ]);
        }

        DB::transaction(function () use ($appointment): void {
            app(SyncAppointmentSchedule::class)->handle($appointment, remove: true);
            $appointment->delete();
        });
    }
}
