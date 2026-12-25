<?php

namespace App\Actions\Services;

use App\Models\Service;
use App\Models\ServiceMaterial;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateServiceMaterials
{
    public function handle(Service $service, array $materials): void
    {
        $seenProducts = [];

        $validated = validator(['materials' => $materials], [
            'materials' => ['present', 'array'],
            'materials.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'materials.*.default_quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001'],
        ], [
            'materials.*.default_quantity.min' => __('services.quantity_must_be_positive'),
        ])->validate();

        foreach ($validated['materials'] as $material) {
            if (isset($seenProducts[$material['product_id']])) {
                throw ValidationException::withMessages([
                    'materials' => __('services.duplicate_product_material'),
                ]);
            }
            $seenProducts[$material['product_id']] = true;
        }

        DB::transaction(function () use ($service, $validated): void {
            $service->materials()->delete();

            foreach ($validated['materials'] as $material) {
                ServiceMaterial::create([
                    'service_id' => $service->id,
                    'product_id' => $material['product_id'],
                    'default_quantity' => bcadd((string) $material['default_quantity'], '0', 3),
                ]);
            }
        });
    }
}
