<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('+1 day', '+30 days');
        $endsAt = clone $startsAt;
        $endsAt->modify('+30 minutes');

        return [
            'client_id' => Client::factory(),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'scheduled',
            'final_charge' => number_format(fake()->numberBetween(0, 50000) / 100, 2, '.', ''),
            'currency' => 'EUR',
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
