<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hasEmail = fake()->boolean(60);

        return [
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => $hasEmail ? fake()->unique()->safeEmail() : null,
            'birth_date' => fake()->optional(0.5)->dateTimeBetween('-80 years', '-18 years'),
            'notes' => fake()->optional(0.3)->paragraph(),
        ];
    }
}
