<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'quantity' => '1.000',
            'unit' => 'pcs',
            'type' => 'manual_increase',
            'occurred_at' => now(),
            'purchase_item_id' => null,
            'reason' => 'Opening stock',
            'note' => null,
            'reverses_id' => null,
            'request_key' => null,
        ];
    }
}
