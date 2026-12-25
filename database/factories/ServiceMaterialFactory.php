<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceMaterial>
 */
class ServiceMaterialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'product_id' => Product::factory(),
            'default_quantity' => '1.000',
        ];
    }
}
