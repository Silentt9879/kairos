<?php

namespace App\Livewire;

use App\Livewire\Concerns\MarksBillsPaid;
use App\Models\Bill;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    use MarksBillsPaid;

    public function render(): View
    {
        $today = CarbonImmutable::today();

        $bills = Auth::user()->bills()
            ->where('is_active', true)
            ->with('latestPayment')
            ->get()
            ->sortBy(fn (Bill $bill) => $bill->nextDueDate());

        // The payments for the last 6 months, this month included.
        $thisMonth = $today->startOfMonth();
        $firstMonth = $thisMonth->subMonths(5);

        $payments = Auth::user()->payments()
            ->with('bill')
            ->whereBetween('payments.period', [$firstMonth, $thisMonth])
            ->get();

        $spending = $this->spendingPerMonth($payments, $firstMonth);

        return view('livewire.dashboard', [
            'hasBills' => Auth::user()->bills()->exists(),
            // Paid: payments for this month. Left: bills whose next due date is this month.
            'paidThisMonth' => $spending->last()['total'] ?? 0.0,
            'leftThisMonth' => (float) $bills->filter(fn (Bill $bill) => $bill->nextDueDate()->isSameMonth($today))->sum('amount'),
            'overdueBills' => $bills->filter(fn (Bill $bill) => $bill->status() === 'overdue'),
            'upcomingBills' => $bills->filter(fn (Bill $bill) => $bill->nextDueDate()->between($today, $today->addDays(7))),
            'spending' => $spending,
            'categories' => $this->spendingPerCategory($payments),
        ]);
    }

    /**
     * The total paid for each of the 6 months from $firstMonth,
     * by the month each payment covers.
     *
     * @param  Collection<int, Payment>  $payments
     * @return Collection<int, array{month: CarbonImmutable, total: float}>
     */
    private function spendingPerMonth(Collection $payments, CarbonImmutable $firstMonth): Collection
    {
        return collect(range(0, 5))->map(function (int $i) use ($firstMonth, $payments) {
            $month = $firstMonth->addMonths($i);

            return [
                'month' => $month,
                'total' => (float) $payments->filter(fn (Payment $payment) => $payment->period->isSameMonth($month))->sum('amount'),
            ];
        });
    }

    /**
     * The total paid per category, highest first, e.g. ['rent' => 7200.0, 'utilities' => 1029.3].
     *
     * @param  Collection<int, Payment>  $payments
     * @return Collection<string, float>
     */
    private function spendingPerCategory(Collection $payments): Collection
    {
        return $payments
            ->groupBy(fn (Payment $payment) => $payment->bill->category)
            ->map(fn (Collection $group) => (float) $group->sum('amount'))
            ->sortDesc();
    }
}
