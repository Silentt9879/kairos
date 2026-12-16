<?php

namespace App\Console\Commands;

use App\Models\Bill;
use App\Notifications\BillDueReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('bills:send-reminders')]
#[Description('Email a reminder for each bill whose reminder window has started')]
class SendBillReminders extends Command
{
    /**
     * Execute the console command. It runs every day (see routes/console.php).
     */
    public function handle(): int
    {
        $sent = 0;

        // lazy() loads the bills in chunks of 1,000 instead of all at once.
        // Demo accounts have made-up email addresses, so they get no reminders.
        $bills = Bill::where('is_active', true)
            ->whereRelation('user', 'is_demo', false)
            ->with(['user', 'latestPayment'])
            ->lazy();

        foreach ($bills as $bill) {
            if (! $bill->needsReminder()) {
                continue;
            }

            $bill->user->notify(new BillDueReminder($bill));
            $bill->markReminded();
            $sent++;
        }

        $this->info(__('Sent :count :reminders.', ['count' => $sent, 'reminders' => Str::plural('reminder', $sent)]));

        return self::SUCCESS;
    }
}
