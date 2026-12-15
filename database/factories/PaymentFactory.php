<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bill_id' => Bill::factory(),
            'amount' => fake()->randomFloat(2, 10, 500),
            'paid_on' => CarbonImmutable::today(),
            'period' => CarbonImmutable::today()->startOfMonth(),
        ];
    }
}
