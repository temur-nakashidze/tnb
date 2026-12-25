<?php

namespace App\Actions\Appointments;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AppointmentServiceMaterial;
use App\Models\Service;
use App\Support\LocalTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateAppointment
{
    public function handle(array $data): Appointment
    {
        $validated = validator($data, [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'final_charge' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'currency' => ['required', 'string', 'in:EUR'],
            'notes' => ['nullable', 'string'],
            'services' => ['required', 'array', 'min:1'],
            'services.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'services.*.agreed_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'services.*.position' => ['nullable', 'integer', 'min:0'],
        ])->validate();

        $services = $validated['services'];
        usort($services, fn (array $a, array $b) => (int) ($a['position'] ?? 0) <=> (int) ($b['position'] ?? 0)
        );

        $listTotal = '0';
        foreach ($services as $service) {
            $svc = Service::findOrFail($service['service_id']);
            $listTotal = bcadd($listTotal, (string) $svc->default_price, 2);
        }
        $listTotal = rtrim(rtrim($listTotal, '0'), '.') ?: '0';
        $listTotal = bcadd($listTotal, '0', 2);

        $finalCharge = (string) ($validated['final_charge'] ?? $listTotal);
        $finalCharge = rtrim(rtrim($finalCharge, '0'), '.');
        $finalCharge = $finalCharge === '' ? '0' : $finalCharge;
        $finalCharge = bcadd($finalCharge, '0', 2);
        if (bccomp($finalCharge, $listTotal, 2) > 0) {
            throw ValidationException::withMessages([
                'final_charge' => __('appointments.final_charge_exceeds_list_total'),
            ]);
        }

        return DB::transaction(function () use ($validated, $services, $finalCharge): Appointment {
            $appointment = Appointment::create([
                'client_id' => $validated['client_id'],
                'starts_at' => LocalTime::toUtc($validated['starts_at']),
                'ends_at' => LocalTime::toUtc($validated['ends_at']),
                'status' => 'scheduled',
                'final_charge' => $finalCharge,
                'currency' => $validated['currency'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($services as $index => $service) {
                $svc = Service::findOrFail($service['service_id']);
                $agreedPrice = $service['agreed_price'] ?? null;
                $agreedPrice = $agreedPrice === null ? $svc->default_price : (string) $agreedPrice;
                $agreedPrice = rtrim(rtrim($agreedPrice, '0'), '.') ?: '0';
                $agreedPrice = bcadd($agreedPrice, '0', 2);

                $appointmentService = AppointmentService::create([
                    'appointment_id' => $appointment->id,
                    'service_id' => $svc->id,
                    'name_snapshot' => $svc->name,
                    'list_price_snapshot' => $svc->default_price,
                    'currency' => 'EUR',
                    'agreed_price' => $agreedPrice,
                    'duration_min_snapshot' => $svc->default_duration_min,
                    'position' => $index,
                    'completed_at' => null,
                    'completion_note' => null,
                ]);

                foreach ($svc->materials()->get() as $material) {
                    $unit = $material->product->unit === 'custom'
                        ? ($material->product->custom_unit ?: 'custom')
                        : $material->product->unit;
                    AppointmentServiceMaterial::create([
                        'appointment_service_id' => $appointmentService->id,
                        'product_id' => $material->product_id,
                        'planned_quantity' => (string) $material->default_quantity,
                        'unit_snapshot' => $unit,
                    ]);
                }
            }

            app(SyncAppointmentSchedule::class)->handle($appointment);

            return $appointment->load(['client', 'services.materials.product']);
        });
    }
}
