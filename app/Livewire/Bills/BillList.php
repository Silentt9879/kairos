<?php

namespace App\Livewire\Bills;

use App\Livewire\Concerns\MarksBillsPaid;
use App\Models\Bill;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Bills')]
class BillList extends Component
{
    use MarksBillsPaid;

    // The filters are kept in the URL, so they survive a refresh and the back button.
    #[Url]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $status = '';

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'status');
    }

    public function render(): View
    {
        $bills = Auth::user()->bills()
            ->when($this->search !== '', fn ($query) => $query->whereLike('name', "%{$this->search}%"))
            ->when($this->category !== '', fn ($query) => $query->where('category', $this->category))
            ->with('latestPayment')
            ->get()
            // The status is worked out from the dates, so it can't be part of the database query.
            ->filter(fn (Bill $bill) => $this->status === '' || $bill->status() === $this->status)
            ->sortBy(fn (Bill $bill) => $bill->nextDueDate())
            ->sortByDesc('is_active'); // inactive bills last (a stable sort keeps the due-date order)

        return view('livewire.bills.bill-list', [
            'bills' => $bills,
            'hasBills' => Auth::user()->bills()->exists(),
            'monthlyCost' => $bills->sum(fn (Bill $bill) => $bill->monthlyCost()),
        ]);
    }
}
