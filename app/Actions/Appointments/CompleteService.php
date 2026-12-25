<?php

namespace App\Actions\Appointments;

use App\Actions\Inventory\ConsumeStock;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Product;
use App\Models\ServiceConsumption;
use Illuminate\Support\Facades\DB;

class CompleteService
{
    public function handle(array $data): Appointment
    {
        $appointmentService = AppointmentService::with('appointment')->findOrFail($data['appointment_service_id'] ?? null);

        if ($appointmentService->completed_at !== null) {
            return $appointmentService->appointment->fresh(['client', 'services.materials.product']);
        }

        $validated = validator($data, [
            'occurred_at' => ['required', 'date'],
            'request_key' => ['required', 'string', 'max:100'],
            'materials' => ['required', 'array', 'min:1'],
            'materials.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'materials.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
            'materials.*.unit' => ['required', 'string', 'max:50'],
        ])->validate();

        if ($appointmentService->completed_at !== null) {
            return $appointmentService->appointment->fresh(['client', 'services.materials.product']);
        }

        return DB::transaction(function () use ($appointmentService, $validated): Appointment {
            $appointmentService->update(['completed_at' => $validated['occurred_at']]);

            foreach ($validated['materials'] as $material) {
                $quantity = bcadd((string) $material['quantity'], '0', 3);
                $unit = $material['unit'];

                $consumption = ServiceConsumption::create([
                    'appointment_service_id' => $appointmentService->id,
                    'product_id' => $material['product_id'],
                    'quantity' => $quantity,
                    'unit' => $unit,
                    'stock_movement_id' => null,
                    'cost_total' => null,
                    'cost_incomplete' => false,
                ]);

                $product = Product::findOrFail($material['product_id']);
                $unitFromProduct = $product->unit === 'custom'
                    ? ($product->custom_unit ?: 'custom')
                    : $product->unit;

                $result = app(ConsumeStock::class)->handle([
                    'product_id' => $material['product_id'],
                    'quantity' => $quantity,
                    'unit' => $unitFromProduct,
                    'occurred_at' => $validated['occurred_at'],
                    'request_key' => $validated['request_key'].'-material-'.$material['product_id'],
                    'service_consumption_id' => $consumption->id,
                    'reason' => 'Service consumption',
                    'note' => null,
                ]);

                $consumption->update([
                    'stock_movement_id' => $result['movement']->id,
                    'cost_total' => $result['cost_total'],
                    'cost_incomplete' => $result['cost_incomplete'],
                ]);
            }

            $this->recalculateAppointmentStatus($appointmentService->appointment);
            app(SyncAppointmentSchedule::class)->handle($appointmentService->appointment);

            return $appointmentService->appointment->fresh(['client', 'services.materials.product']);
        });
    }

    private function recalculateAppointmentStatus(Appointment $appointment): void
    {
        $allCompleted = $appointment->services->every(fn ($s) => $s->completed_at !== null);

        if ($allCompleted && $appointment->status !== 'completed') {
            $appointment->update(['status' => 'completed']);
        }
    }
}
