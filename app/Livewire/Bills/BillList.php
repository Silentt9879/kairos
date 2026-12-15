<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Bills')]
class BillList extends Component
{
    /**
     * Record a payment for the bill's next due period.
     */
    public function markPaid(int $billId): void
    {
        $bill = Bill::findOrFail($billId);

        $this->authorize('update', $bill);

        // Guards against a double click paying next month's bill too.
        if ($bill->status() === 'paid') {
            Flux::toast(text: __(':name is already paid.', ['name' => $bill->name]));

            return;
        }

        $payment = $bill->markPaid();

        Flux::toast(variant: 'success', text: __(':name marked as paid for :period.', [
            'name' => $bill->name,
            'period' => $payment->period->format('F Y'),
        ]));
    }

    public function render(): View
    {
        $bills = Auth::user()->bills()
            ->with('latestPayment')
            ->get()
            ->sortBy(fn (Bill $bill) => $bill->nextDueDate());

        return view('livewire.bills.bill-list', ['bills' => $bills]);
    }
}
