<?php

namespace Tests\Feature\Bills;

use App\Models\Bill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DueDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_monthly_bill_is_due_this_month_if_the_due_day_has_not_passed(): void
    {
        $this->travelTo('2026-03-10');

        $bill = Bill::factory()->create(['due_day' => 15]);

        $this->assertSame('2026-03-15', $bill->nextDueDate()->toDateString());
        $this->assertSame('due', $bill->status());
    }

    public function test_a_new_monthly_bill_is_due_next_month_if_the_due_day_has_passed(): void
    {
        $this->travelTo('2026-03-20');

        $bill = Bill::factory()->create(['due_day' => 15]);

        $this->assertSame('2026-04-15', $bill->nextDueDate()->toDateString());
        $this->assertSame('due', $bill->status());
    }

    public function test_a_due_day_past_the_end_of_the_month_falls_on_the_last_day(): void
    {
        $this->travelTo('2026-02-01');

        $bill = Bill::factory()->create(['due_day' => 31]);

        $this->assertSame('2026-02-28', $bill->nextDueDate()->toDateString());
    }

    public function test_an_unpaid_bill_is_overdue_after_its_due_date_even_in_the_next_month(): void
    {
        $this->travelTo('2026-03-10');
        $bill = Bill::factory()->create(['due_day' => 15]);

        $this->travelTo('2026-03-16');
        $this->assertSame('overdue', $bill->status());

        $this->travelTo('2026-04-02');
        $this->assertSame('overdue', $bill->status());
        $this->assertSame('2026-03-15', $bill->nextDueDate()->toDateString());
    }

    public function test_paying_a_monthly_bill_moves_the_due_date_to_next_month(): void
    {
        $this->travelTo('2026-03-10');
        $bill = Bill::factory()->create(['due_day' => 15, 'amount' => 120.50]);

        $payment = $bill->markPaid();

        $this->assertSame('2026-03-01', $payment->period->toDateString());
        $this->assertSame('2026-03-10', $payment->paid_on->toDateString());
        $this->assertSame('120.50', $payment->amount);
        $this->assertSame('2026-04-15', $bill->nextDueDate()->toDateString());
        $this->assertSame('paid', $bill->status());

        // In April, April's bill is due again.
        $this->travelTo('2026-04-01');
        $this->assertSame('due', $bill->refresh()->status());
    }

    public function test_paying_an_overdue_bill_pays_the_missed_month_first(): void
    {
        $this->travelTo('2026-03-10');
        $bill = Bill::factory()->create(['due_day' => 15]);

        $this->travelTo('2026-04-02');
        $payment = $bill->markPaid();

        $this->assertSame('2026-03-01', $payment->period->toDateString());
        $this->assertSame('2026-04-15', $bill->nextDueDate()->toDateString());
        $this->assertSame('due', $bill->status());
    }

    public function test_a_yearly_bill_is_due_once_a_year_in_its_due_month(): void
    {
        $this->travelTo('2026-01-10');
        $bill = Bill::factory()->yearly(dueMonth: 3)->create(['due_day' => 20]);

        $this->assertSame('2026-03-20', $bill->nextDueDate()->toDateString());
        $this->assertSame('due', $bill->status());

        $payment = $bill->markPaid();

        $this->assertSame('2026-03-01', $payment->period->toDateString());
        $this->assertSame('2027-03-20', $bill->nextDueDate()->toDateString());
        $this->assertSame('paid', $bill->status());

        // Next January the 2027 bill is due.
        $this->travelTo('2027-01-05');
        $this->assertSame('due', $bill->refresh()->status());
    }

    public function test_a_yearly_bill_added_after_its_due_date_is_due_next_year(): void
    {
        $this->travelTo('2026-05-01');

        $bill = Bill::factory()->yearly(dueMonth: 3)->create(['due_day' => 20]);

        $this->assertSame('2027-03-20', $bill->nextDueDate()->toDateString());
    }

    public function test_an_inactive_bill_has_the_inactive_status(): void
    {
        $bill = Bill::factory()->inactive()->create();

        $this->assertSame('inactive', $bill->status());
    }
}
