<?php

namespace App\Livewire\Bills;

use App\Livewire\Concerns\MarksBillsPaid;
use App\Models\Bill;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Bills')]
class BillList extends Component
{
    use MarksBillsPaid;

    public function render(): View
    {
        $bills = Auth::user()->bills()
            ->with('latestPayment')
            ->get()
            ->sortBy(fn (Bill $bill) => $bill->nextDueDate());

        return view('livewire.bills.bill-list', ['bills' => $bills]);
    }
}
