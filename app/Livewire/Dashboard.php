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

        $spending = $this->spendingPerMonth($today->startOfMonth());

        return view('livewire.dashboard', [
            'hasBills' => Auth::user()->bills()->exists(),
            // Paid: payments for this month. Left: bills whose next due date is this month.
            'paidThisMonth' => $spending->last()['total'] ?? 0.0,
            'leftThisMonth' => (float) $bills->filter(fn (Bill $bill) => $bill->nextDueDate()->isSameMonth($today))->sum('amount'),
            'overdueBills' => $bills->filter(fn (Bill $bill) => $bill->status() === 'overdue'),
            'upcomingBills' => $bills->filter(fn (Bill $bill) => $bill->nextDueDate()->between($today, $today->addDays(7))),
            'spending' => $spending,
        ]);
    }

    /**
     * The total paid for each of the last 6 months (this month included),
     * by the month each payment covers.
     *
     * @return Collection<int, array{month: CarbonImmutable, total: float}>
     */
    private function spendingPerMonth(CarbonImmutable $thisMonth): Collection
    {
        $firstMonth = $thisMonth->subMonths(5);

        $payments = Auth::user()->payments()
            ->where('payments.period', '>=', $firstMonth)
            ->get();

        return collect(range(0, 5))->map(function (int $i) use ($firstMonth, $payments) {
            $month = $firstMonth->addMonths($i);

            return [
                'month' => $month,
                'total' => (float) $payments->filter(fn (Payment $payment) => $payment->period->isSameMonth($month))->sum('amount'),
            ];
        });
    }
}
