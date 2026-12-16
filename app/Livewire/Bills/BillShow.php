<?php

namespace App\Livewire\Bills;

use App\Livewire\Concerns\MarksBillsPaid;
use App\Models\Bill;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * One bill's details and its payment history.
 */
class BillShow extends Component
{
    use MarksBillsPaid;

    public Bill $bill;

    public function mount(Bill $bill): void
    {
        $this->authorize('view', $bill);

        $this->bill = $bill;
    }

    /**
     * Undo a payment that was recorded by mistake.
     */
    public function undoPayment(int $paymentId): void
    {
        $this->authorize('update', $this->bill);

        $payment = $this->bill->latestPayment;

        // The id has to match the latest payment, so a double click can't undo two payments.
        if ($payment?->id !== $paymentId) {
            return;
        }

        $this->bill->undoLatestPayment();

        Flux::toast(text: __('Payment for :period undone.', ['period' => $payment->period->format('F Y')]));
    }

    /**
     * Delete the bill. The database deletes its payments too (cascadeOnDelete in the payments migration).
     */
    public function deleteBill(): void
    {
        $this->authorize('delete', $this->bill);

        $this->bill->delete();

        Flux::toast(text: __(':name deleted.', ['name' => $this->bill->name]));

        $this->redirectRoute('bills.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.bills.bill-show', [
            'payments' => $this->bill->payments()->latest('period')->get(),
        ])->title($this->bill->name);
    }
}
