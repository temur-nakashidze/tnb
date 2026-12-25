<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\ClientPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientPaymentFactory extends Factory
{
    /**
     * @extends Factory<ClientPayment>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'amount' => number_format(fake()->randomFloat(2, 1, 1000), 2, '.', ''),
            'currency' => 'EUR',
            'received_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'note' => fake()->optional()->sentence(),
            'reverses_id' => null,
            'request_key' => 'payment-'.fake()->unique()->uuid(),
        ];
    }
}
