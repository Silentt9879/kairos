<?php

namespace Database\Seeders;

use App\Models\Bill;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a demo account with bills and about six months of payments.
     * Sign in as test@example.com with the password "password".
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $sixMonthsAgo = CarbonImmutable::today()->subMonths(6)->startOfMonth();
        $thisMonth = CarbonImmutable::today()->startOfMonth();
        $nextMonth = $thisMonth->addMonth();

        // Paid up to next month: this month's bill is already paid.
        // Paid up to this month: this month's bill is still open (due or overdue).
        $this->addBill($user, ['name' => 'Rent', 'category' => 'rent', 'amount' => 1200, 'due_day' => 1], $sixMonthsAgo, paidUntil: $nextMonth);
        $this->addBill($user, ['name' => 'Music streaming', 'category' => 'subscription', 'amount' => 16.90, 'due_day' => 3], $sixMonthsAgo, paidUntil: $nextMonth);
        $this->addBill($user, ['name' => 'Electricity', 'category' => 'utilities', 'amount' => 180.50, 'due_day' => 10], $sixMonthsAgo, paidUntil: $thisMonth);
        $this->addBill($user, ['name' => 'Water', 'category' => 'utilities', 'amount' => 25.30, 'due_day' => 18], $sixMonthsAgo, paidUntil: $thisMonth);
        $this->addBill($user, ['name' => 'Home internet', 'category' => 'internet', 'amount' => 129, 'due_day' => 20], $sixMonthsAgo, paidUntil: $thisMonth);
        $this->addBill($user, ['name' => 'Mobile plan', 'category' => 'phone', 'amount' => 58, 'due_day' => 25], $thisMonth->subMonths(3), paidUntil: $thisMonth);
        $this->addBill($user, [
            'name' => 'Car insurance',
            'category' => 'insurance',
            'amount' => 1450,
            'frequency' => 'yearly',
            'due_month' => $thisMonth->subMonths(3)->month,
            'due_day' => 12,
            'remind_days_before' => 14,
        ], $sixMonthsAgo, paidUntil: $nextMonth);
        $this->addBill($user, ['name' => 'Gym membership', 'category' => 'other', 'amount' => 99, 'due_day' => 7, 'is_active' => false], $sixMonthsAgo, paidUntil: $thisMonth->subMonths(2));
    }

    /**
     * Add a bill as if it was created on $addedOn, and pay every period due before $paidUntil.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function addBill(User $user, array $attributes, CarbonImmutable $addedOn, CarbonImmutable $paidUntil): void
    {
        $bill = Bill::factory()->for($user)->create([...$attributes, 'created_at' => $addedOn]);

        while ($bill->nextDueDate()->lessThan($paidUntil)) {
            // Paid two days before the due date, but never in the future.
            $paidOn = $bill->nextDueDate()->subDays(2)->min(CarbonImmutable::today());

            $bill->markPaid($paidOn);
        }
    }
}
