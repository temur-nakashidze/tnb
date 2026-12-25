<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\ClientCreditMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientCreditMovementFactory extends Factory
{
    /**
     * @extends Factory<ClientCreditMovement>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'type' => 'deposit',
            'amount' => number_format(fake()->randomFloat(2, 1, 1000), 2, '.', ''),
            'appointment_id' => null,
            'client_payment_id' => null,
            'refund_id' => null,
            'occurred_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'note' => fake()->optional()->sentence(),
            'request_key' => 'credit-movement-'.fake()->unique()->uuid(),
        ];
    }
}
