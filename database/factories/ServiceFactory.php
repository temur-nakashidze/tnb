<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_category_id' => fake()->optional()->randomElement(
                ServiceCategory::query()->pluck('id')->all()
            ),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'default_price' => number_format(fake()->numberBetween(0, 50000) / 100, 2, '.', ''),
            'currency' => 'EUR',
            'default_duration_min' => fake()->numberBetween(15, 180),
            'is_active' => true,
            'internal_notes' => fake()->optional()->sentence(),
        ];
    }
}
