<?php

namespace Database\Factories;

use App\Models\AppointmentServiceMaterial;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentServiceMaterialFactory extends Factory
{
    /**
     * @extends Factory<AppointmentServiceMaterial>
     */
    public function definition(): array
    {
        $product = Product::inRandomOrder()->first() ?? Product::factory()->create();
        $unit = $product->unit === 'custom' ? ($product->custom_unit ?? 'custom') : $product->unit;

        return [
            'product_id' => $product->id,
            'planned_quantity' => number_format(fake()->randomFloat(3, 0.001, 10), 3, '.', ''),
            'unit_snapshot' => $unit,
        ];
    }
}
