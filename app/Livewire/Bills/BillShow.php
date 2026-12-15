<?php

namespace App\Livewire\Bills;

use App\Livewire\Concerns\MarksBillsPaid;
use App\Models\Bill;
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

    public function render(): View
    {
        return view('livewire.bills.bill-show', [
            'payments' => $this->bill->payments()->latest('period')->get(),
        ])->title($this->bill->name);
    }
}
