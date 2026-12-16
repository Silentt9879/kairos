<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * One bill's details and its payment history.
 */
class BillShow extends Component
{
    public Bill $bill;

    /** The payment form. */
    public string $amount = '';

    public string $paid_on = '';

    public function mount(Bill $bill): void
    {
        $this->authorize('view', $bill);

        $this->bill = $bill;
    }

    /**
     * Open the payment form, filled in with the bill's usual amount and today's date.
     */
    public function openPaymentForm(): void
    {
        $this->resetValidation();
        $this->amount = $this->bill->amount;
        $this->paid_on = CarbonImmutable::today()->toDateString();

        Flux::modal('record-payment')->show();
    }

    /**
     * Record a payment with the amount and date from the form.
     */
    public function recordPayment(): void
    {
        $this->authorize('update', $this->bill);

        $data = $this->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
        ]);

        Flux::modal('record-payment')->close();

        // Guards against a double click paying next month's bill too.
        if (! $this->bill->canBeMarkedPaid()) {
            return;
        }

        $payment = $this->bill->markPaid(CarbonImmutable::parse($data['paid_on']), $data['amount']);

        Flux::toast(variant: 'success', text: __(':name marked as paid for :period.', [
            'name' => $this->bill->name,
            'period' => $payment->period->format('F Y'),
        ]));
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
