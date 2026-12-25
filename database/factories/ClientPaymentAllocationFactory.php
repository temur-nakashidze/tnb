<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\ClientPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientPaymentAllocationFactory extends Factory
{
    /**
     * @extends Factory<ClientPaymentAllocation>
     */
    public function definition(): array
    {
        return [
            'client_payment_id' => ClientPayment::factory(),
            'appointment_id' => Appointment::factory(),
            'kind' => 'charge',
            'amount' => number_format(fake()->randomFloat(2, 1, 1000), 2, '.', ''),
        ];
    }
}
