<?php

namespace App\Actions\Appointments;

use App\Models\Appointment;
use App\Support\LocalTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateAppointment
{
    public function handle(Appointment $appointment, array $data): Appointment
    {
        $validated = validator($data, [
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'final_charge' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'currency' => ['required', 'string', 'in:EUR'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:scheduled,completed,cancelled,no_show'],
            'services' => ['nullable', 'array'],
            'services.*.id' => ['required', 'integer', 'exists:appointment_services,id'],
            'services.*.agreed_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'services.*.position' => ['nullable', 'integer', 'min:0'],
        ])->validate();

        if ($appointment->status === 'completed') {
            throw ValidationException::withMessages([
                'status' => __('appointments.completed_appointment_locked'),
            ]);
        }

        return DB::transaction(function () use ($appointment, $validated): Appointment {
            $appointment->update([
                'starts_at' => LocalTime::toUtc($validated['starts_at']),
                'ends_at' => LocalTime::toUtc($validated['ends_at']),
                'final_charge' => $validated['final_charge'] ?? $appointment->final_charge,
                'currency' => $validated['currency'],
                'notes' => $validated['notes'] ?? null,
                'status' => $validated['status'],
            ]);

            foreach ($validated['services'] ?? [] as $service) {
                $appointmentService = $appointment->services()->whereKey($service['id'])->firstOrFail();

                if ($appointmentService->completed_at !== null) {
                    throw ValidationException::withMessages([
                        'services' => __('appointments.completed_service_locked', [
                            'name' => $appointmentService->name_snapshot,
                        ]),
                    ]);
                }

                $agreedPrice = $service['agreed_price'] ?? null;
                $agreedPrice = $agreedPrice === null ? $appointmentService->list_price_snapshot : (string) $agreedPrice;
                $agreedPrice = rtrim(rtrim($agreedPrice, '0'), '.') ?: '0';
                $agreedPrice = bcadd($agreedPrice, '0', 2);

                $appointmentService->update([
                    'agreed_price' => $agreedPrice,
                    'position' => $service['position'] ?? $appointmentService->position,
                ]);
            }

            app(SyncAppointmentSchedule::class)->handle($appointment);

            return $appointment->fresh(['client', 'services.materials.product']);
        });
    }
}
