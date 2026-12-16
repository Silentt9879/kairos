<?php

namespace App\Console\Commands;

use App\Models\Bill;
use App\Notifications\BillDueReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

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
        $failed = 0;

        // lazy() loads the bills in chunks of 1,000 instead of all at once.
        // Only confirmed addresses get reminders, so nobody can have them sent to a stranger.
        // Demo accounts have made-up addresses, so they get none.
        $bills = Bill::where('is_active', true)
            ->whereHas('user', fn (Builder $user) => $user->where('is_demo', false)->whereNotNull('email_verified_at'))
            ->with(['user', 'latestPayment'])
            ->lazy();

        foreach ($bills as $bill) {
            if (! $bill->needsReminder()) {
                continue;
            }

            // If one email fails, log it and carry on. The next run tries that bill again.
            try {
                $bill->user->notify(new BillDueReminder($bill));
            } catch (TransportExceptionInterface $e) {
                report($e);
                $failed++;

                continue;
            }

            $bill->markReminded();
            $sent++;
        }

        $message = 'Sent '.$sent.' '.Str::plural('reminder', $sent).'.';

        if ($failed > 0) {
            $this->error($message.' '.$failed.' failed.');

            return self::FAILURE;
        }

        $this->info($message);

        return self::SUCCESS;
    }
}
