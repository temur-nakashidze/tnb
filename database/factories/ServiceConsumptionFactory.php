<?php

namespace Database\Factories;

use App\Models\ServiceConsumption;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceConsumptionFactory extends Factory
{
    /**
     * @extends Factory<ServiceConsumption>
     */
    public function definition(): array
    {
        return [
            'quantity' => number_format(fake()->randomFloat(3, 0.001, 10), 3, '.', ''),
            'unit' => 'pcs',
            'cost_total' => null,
            'cost_incomplete' => false,
        ];
    }
}
