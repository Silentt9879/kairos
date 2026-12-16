<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $category
 * @property string $amount
 * @property string $frequency
 * @property int $due_day
 * @property int|null $due_month
 * @property int $remind_days_before
 * @property string|null $notes
 * @property bool $is_active
 * @property CarbonImmutable|null $last_reminded_period
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Payment|null $latestPayment
 */
#[Fillable(['name', 'category', 'amount', 'frequency', 'due_day', 'due_month', 'remind_days_before', 'notes', 'is_active'])]
class Bill extends Model
{
    /** @use HasFactory<BillFactory> */
    use HasFactory;

    public const CATEGORIES = ['utilities', 'internet', 'phone', 'subscription', 'rent', 'insurance', 'loan', 'other'];

    public const FREQUENCIES = ['monthly', 'yearly'];

    /** Worked out by status(), not stored in the database. */
    public const STATUSES = ['overdue', 'due', 'paid', 'inactive'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_day' => 'integer',
            'due_month' => 'integer',
            'remind_days_before' => 'integer',
            'is_active' => 'boolean',
            'last_reminded_period' => 'date',
        ];
    }

    /**
     * Only yearly bills have a due month, wherever the bill is saved from (the form or the API).
     */
    protected static function booted(): void
    {
        static::saving(function (Bill $bill) {
            if ($bill->frequency !== 'yearly') {
                $bill->due_month = null;
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * The payment for the most recent period.
     *
     * @return HasOne<Payment, $this>
     */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany('period');
    }

    /**
     * The next date this bill has to be paid.
     *
     * If it has been paid before, that's the due date in the period after
     * the last paid one. If it has never been paid, it's the first due date
     * on or after the day the bill was added.
     */
    public function nextDueDate(): CarbonImmutable
    {
        if ($this->latestPayment) {
            return $this->dueDateIn($this->periodAfter($this->latestPayment->period));
        }

        $addedOn = ($this->created_at ?? CarbonImmutable::today())->startOfDay();
        $dueDate = $this->dueDateIn($addedOn);

        if ($dueDate->lessThan($addedOn)) {
            return $this->dueDateIn($this->periodAfter($dueDate));
        }

        return $dueDate;
    }

    /**
     * One of: inactive, overdue, paid or due.
     */
    public function status(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        $today = CarbonImmutable::today();

        if ($this->nextDueDate()->lessThan($today)) {
            return 'overdue';
        }

        // The period we are in now: this month, or this year's due month for yearly bills.
        $currentPeriod = $this->dueDateIn($today)->startOfMonth();

        if ($this->latestPayment && $this->latestPayment->period->greaterThanOrEqualTo($currentPeriod)) {
            return 'paid';
        }

        return 'due';
    }

    /**
     * What the bill costs per month on average: a yearly bill is spread over 12 months.
     */
    public function monthlyCost(): float
    {
        if (! $this->is_active) {
            return 0.0;
        }

        return $this->frequency === 'yearly' ? (float) $this->amount / 12 : (float) $this->amount;
    }

    /**
     * Only active bills that are due or overdue can be marked paid.
     */
    public function canBeMarkedPaid(): bool
    {
        return in_array($this->status(), ['due', 'overdue']);
    }

    /**
     * Record a payment for the bill's next due period.
     * Without a date or an amount, it was paid today and for the bill's usual amount.
     */
    public function markPaid(?CarbonImmutable $paidOn = null, ?string $amount = null): Payment
    {
        $payment = $this->payments()->create([
            'amount' => $amount ?? $this->amount,
            'paid_on' => $paidOn ?? CarbonImmutable::today(),
            'period' => $this->nextDueDate()->startOfMonth(),
        ]);

        // Keep the loaded relation up to date so nextDueDate() and status() see this payment.
        $this->setRelation('latestPayment', $payment);

        return $payment;
    }

    /**
     * Delete the latest payment, so the period it covered is due again.
     *
     * Only the latest one can be undone: nextDueDate() counts from it, so removing
     * an older payment would leave a gap that never shows as due.
     */
    public function undoLatestPayment(): void
    {
        $this->latestPayment?->delete();

        // Forget the deleted payment, so nextDueDate() and status() look up the one before it.
        $this->unsetRelation('latestPayment');
    }

    /**
     * A reminder goes out once per period, from remind_days_before days
     * before the due date. If that day was missed, it goes out late.
     */
    public function needsReminder(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $dueDate = $this->nextDueDate();

        if ($this->last_reminded_period?->equalTo($dueDate->startOfMonth())) {
            return false;
        }

        return CarbonImmutable::today()->greaterThanOrEqualTo($dueDate->subDays($this->remind_days_before));
    }

    /**
     * Remember that the reminder for the next due period has been sent.
     */
    public function markReminded(): void
    {
        $this->last_reminded_period = $this->nextDueDate()->startOfMonth();
        $this->save();
    }

    /**
     * The due date in the month of $date (monthly bills) or in the year of $date (yearly bills).
     * A due day past the end of the month falls on the month's last day, e.g. the 31st becomes 28 Feb.
     */
    public function dueDateIn(CarbonImmutable $date): CarbonImmutable
    {
        $month = $this->frequency === 'yearly' ? (int) $this->due_month : $date->month;
        $firstOfMonth = $date->setDate($date->year, $month, 1)->startOfDay();

        return $firstOfMonth->setDay(min($this->due_day, $firstOfMonth->daysInMonth));
    }

    /**
     * The first day of the next billing period: one month later, or one year later.
     */
    private function periodAfter(CarbonImmutable $date): CarbonImmutable
    {
        $firstOfMonth = $date->startOfMonth();

        return $this->frequency === 'yearly' ? $firstOfMonth->addYear() : $firstOfMonth->addMonth();
    }
}
