<?php

namespace App\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Fills an account with example bills and about six months of payments.
 * Used by the "Try the demo" button and by the database seeder.
 */
class CreateDemoBills
{
    public function handle(User $user): void
    {
        $thisMonth = CarbonImmutable::today()->startOfMonth();
        $nextMonth = $thisMonth->addMonth();
        $sixMonthsAgo = $thisMonth->subMonths(6);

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
        $bill = $user->bills()->make([
            'frequency' => 'monthly',
            'remind_days_before' => 3,
            'is_active' => true,
            ...$attributes,
        ]);
        $bill->created_at = $addedOn;
        $bill->save();

        while ($bill->nextDueDate()->lessThan($paidUntil)) {
            // Paid two days before the due date, but never in the future.
            $paidOn = $bill->nextDueDate()->subDays(2)->min(CarbonImmutable::today());

            $bill->markPaid($paidOn);
        }
    }
}
