<?php

namespace Tests\Feature\Bills;

use App\Models\Bill;
use App\Models\User;
use App\Notifications\BillDueReminder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_a_reminder_is_sent_when_the_reminder_window_starts(): void
    {
        $this->travelTo('2026-03-01');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['due_day' => 10, 'remind_days_before' => 3]);

        // The window starts on 7 March, 3 days before the due date.
        $this->travelTo('2026-03-06');
        $this->artisan('bills:send-reminders')->expectsOutput('Sent 0 reminders.')->assertSuccessful();
        Notification::assertNothingSent();

        $this->travelTo('2026-03-07');
        $this->artisan('bills:send-reminders')->expectsOutput('Sent 1 reminder.')->assertSuccessful();
        Notification::assertSentTo($user, BillDueReminder::class, fn (BillDueReminder $reminder) => $reminder->bill->is($bill));
    }

    public function test_each_period_gets_only_one_reminder(): void
    {
        $this->travelTo('2026-03-01');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['due_day' => 10, 'remind_days_before' => 3]);

        $this->travelTo('2026-03-07');
        $this->artisan('bills:send-reminders');
        $this->artisan('bills:send-reminders');

        $this->travelTo('2026-03-08');
        $this->artisan('bills:send-reminders');

        Notification::assertSentToTimes($user, BillDueReminder::class, 1);
        $this->assertSame('2026-03-01', $bill->refresh()->last_reminded_period?->toDateString());
    }

    public function test_the_next_period_gets_its_own_reminder(): void
    {
        $this->travelTo('2026-03-01');
        $user = User::factory()->create();
        $bill = Bill::factory()->for($user)->create(['due_day' => 10, 'remind_days_before' => 3]);

        $this->travelTo('2026-03-07');
        $this->artisan('bills:send-reminders');
        $bill->markPaid();

        $this->travelTo('2026-04-07');
        $this->artisan('bills:send-reminders');

        Notification::assertSentToTimes($user, BillDueReminder::class, 2);
    }

    public function test_a_bill_paid_before_its_window_gets_no_reminder(): void
    {
        $this->travelTo('2026-03-01');
        $bill = Bill::factory()->create(['due_day' => 10, 'remind_days_before' => 3]);
        $bill->markPaid();

        $this->travelTo('2026-03-07');
        $this->artisan('bills:send-reminders');

        Notification::assertNothingSent();
    }

    public function test_inactive_bills_get_no_reminder(): void
    {
        $this->travelTo('2026-03-01');
        Bill::factory()->inactive()->create(['due_day' => 10, 'remind_days_before' => 3]);

        $this->travelTo('2026-03-08');
        $this->artisan('bills:send-reminders');

        Notification::assertNothingSent();
    }

    public function test_unconfirmed_email_addresses_get_no_reminder(): void
    {
        $this->travelTo('2026-03-08');
        Bill::factory()->for(User::factory()->unverified())->create(['due_day' => 10, 'remind_days_before' => 3]);

        $this->artisan('bills:send-reminders');

        Notification::assertNothingSent();
    }

    public function test_a_missed_reminder_is_sent_late_as_an_overdue_reminder(): void
    {
        $this->travelTo('2026-03-01');
        $user = User::factory()->create();
        Bill::factory()->for($user)->create(['name' => 'Electricity', 'due_day' => 10, 'remind_days_before' => 3]);

        // The scheduler didn't run for a while.
        $this->travelTo('2026-03-12');
        $this->artisan('bills:send-reminders');

        Notification::assertSentTo($user, BillDueReminder::class, function (BillDueReminder $reminder) use ($user) {
            return $reminder->toMail($user)->subject === 'Overdue: Electricity';
        });
    }

    public function test_the_reminder_email_says_what_is_due_and_links_to_the_bill(): void
    {
        $this->travelTo('2026-03-01');
        $user = User::factory()->create(['name' => 'Aina']);
        $bill = Bill::factory()->for($user)->create(['name' => 'Home internet', 'amount' => 129, 'due_day' => 20]);

        $mail = (new BillDueReminder($bill))->toMail($user);

        $this->assertSame('Reminder: Home internet is due on 20 March 2026', $mail->subject);
        $this->assertSame('Hi Aina,', $mail->greeting);
        $this->assertContains('Home internet (RM 129.00) is due on 20 March 2026.', $mail->introLines);
        $this->assertSame(route('bills.show', $bill), $mail->actionUrl);
    }

    public function test_reminders_are_scheduled_every_morning(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event) => str_contains((string) $event->command, 'bills:send-reminders'));

        $this->assertCount(1, $events);
        $this->assertSame('0 8 * * *', $events->first()?->expression);
    }
}
