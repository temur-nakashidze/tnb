<?php

namespace App\Actions\Appointments;

use App\Models\Appointment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CancelAppointment
{
    public function handle(Appointment $appointment, array $data): Appointment
    {
        $validated = Validator::make($data, [
            'status' => ['required', 'string', 'in:cancelled,no_show'],
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
            'confirm' => ['sometimes', 'boolean'],
        ])->validate();

        $hasCompletedServices = $appointment->services()->whereNotNull('completed_at')->exists();

        if ($hasCompletedServices && ! ($validated['confirm'] ?? false)) {
            throw ValidationException::withMessages([
                'confirm' => __('appointments.confirm_cancel_completed'),
            ]);
        }

        return DB::transaction(function () use ($appointment, $validated): Appointment {
            $appointment->update([
                'status' => $validated['status'],
                'cancelled_at' => now(),
                'cancellation_reason' => $validated['cancellation_reason'] ?? null,
            ]);

            app(SyncAppointmentSchedule::class)->handle($appointment);

            return $appointment->fresh(['client', 'services']);
        });
    }
}
