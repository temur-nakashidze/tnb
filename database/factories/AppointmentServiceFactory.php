<?php

namespace Database\Factories;

use App\Models\AppointmentService;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentServiceFactory extends Factory
{
    /**
     * @extends Factory<AppointmentService>
     */
    public function definition(): array
    {
        $service = Service::inRandomOrder()->first() ?? Service::factory()->create();

        return [
            'service_id' => $service->id,
            'name_snapshot' => $service->name,
            'list_price_snapshot' => $service->default_price,
            'currency' => 'EUR',
            'agreed_price' => null,
            'duration_min_snapshot' => $service->default_duration_min,
            'position' => fake()->numberBetween(0, 10),
        ];
    }
}
