<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_category_id' => fake()->optional()->randomElement(
                ProductCategory::query()->pluck('id')->all()
            ),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'unit' => fake()->randomElement(['pcs', 'ml', 'g', 'U', 'box', 'vial']),
            'custom_unit' => null,
            'min_stock' => number_format(fake()->numberBetween(0, 20000) / 1000, 3, '.', ''),
            'is_active' => true,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
