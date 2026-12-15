<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$name, $category] = fake()->randomElement([
            ['Electricity', 'utilities'],
            ['Water', 'utilities'],
            ['Home internet', 'internet'],
            ['Mobile plan', 'phone'],
            ['Music streaming', 'subscription'],
            ['Rent', 'rent'],
            ['Car insurance', 'insurance'],
            ['Car loan', 'loan'],
        ]);

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'category' => $category,
            'amount' => fake()->randomFloat(2, 10, 500),
            'frequency' => 'monthly',
            'due_day' => fake()->numberBetween(1, 28),
            'due_month' => null,
            'remind_days_before' => 3,
            'notes' => null,
            'is_active' => true,
        ];
    }

    /**
     * A bill paid once a year, in the given month.
     */
    public function yearly(int $dueMonth = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'frequency' => 'yearly',
            'due_month' => $dueMonth,
        ]);
    }

    /**
     * A bill that is no longer tracked.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
