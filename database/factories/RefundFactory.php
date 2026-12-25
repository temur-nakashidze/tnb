<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;

class RefundFactory extends Factory
{
    /**
     * @extends Factory<Refund>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'source' => 'payment',
            'client_payment_allocation_id' => null,
            'amount' => number_format(fake()->randomFloat(2, 1, 1000), 2, '.', ''),
            'currency' => 'EUR',
            'reason' => fake()->sentence(),
            'refunded_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'request_key' => 'refund-'.fake()->unique()->uuid(),
        ];
    }
}
