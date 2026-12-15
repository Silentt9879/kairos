<?php

namespace App\Notifications;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The reminder email for one bill. It's sent by the bills:send-reminders command.
 */
class BillDueReminder extends Notification
{
    public function __construct(public Bill $bill) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $bill = $this->bill;
        $dueOn = $bill->nextDueDate()->format('j F Y');
        $amount = 'RM '.number_format((float) $bill->amount, 2);

        $message = (new MailMessage)->greeting(__('Hi :name,', ['name' => $notifiable->name]));

        if ($bill->status() === 'overdue') {
            $message->subject(__('Overdue: :bill', ['bill' => $bill->name]))
                ->line(__(':bill (:amount) was due on :date and is not marked as paid yet.', ['bill' => $bill->name, 'amount' => $amount, 'date' => $dueOn]));
        } else {
            $message->subject(__('Reminder: :bill is due on :date', ['bill' => $bill->name, 'date' => $dueOn]))
                ->line(__(':bill (:amount) is due on :date.', ['bill' => $bill->name, 'amount' => $amount, 'date' => $dueOn]));
        }

        return $message
            ->action(__('View bill'), route('bills.show', $bill))
            ->line(__('Already paid? Open the bill and click Mark paid.'));
    }
}
