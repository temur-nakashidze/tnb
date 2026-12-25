<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseFactory extends Factory
{
    /**
     * @extends Factory<Expense>
     */
    public function definition(): array
    {
        return [
            'expense_category_id' => ExpenseCategory::factory(),
            'description' => fake()->sentence(3),
            'amount' => number_format(fake()->randomFloat(2, 1, 2000), 2, '.', ''),
            'currency' => 'EUR',
            'incurred_on' => fake()->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
            'payee' => fake()->company(),
            'supplier_id' => Supplier::factory(),
            'note' => fake()->optional()->sentence(),
            'attachment_path' => null,
            'request_key' => 'expense-'.fake()->unique()->uuid(),
        ];
    }
}
