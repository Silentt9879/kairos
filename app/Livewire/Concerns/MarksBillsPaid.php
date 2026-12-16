<?php

namespace App\Livewire\Concerns;

use App\Models\Bill;
use Flux\Flux;

/**
 * The one-click "Mark paid" action, shared by the bills list and the dashboard.
 */
trait MarksBillsPaid
{
    /**
     * Record a payment of the bill's usual amount, paid today, for its next due period.
     */
    public function markPaid(int $billId): void
    {
        $bill = Bill::findOrFail($billId);

        $this->authorize('update', $bill);

        // Also guards against a double click paying next month's bill too.
        if (! $bill->canBeMarkedPaid()) {
            Flux::toast(text: __(':name has nothing due right now.', ['name' => $bill->name]));

            return;
        }

        $payment = $bill->markPaid();

        Flux::toast(variant: 'success', text: __(':name marked as paid for :period.', [
            'name' => $bill->name,
            'period' => $payment->period->format('F Y'),
        ]));
    }
}
