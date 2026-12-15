<?php

namespace App\Livewire\Bills;

use App\Concerns\BillValidationRules;
use App\Models\Bill;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Adds a new bill, or edits an existing one.
 * The form fields are named after the bills table columns.
 */
class BillForm extends Component
{
    use BillValidationRules;

    /** The bill being edited, or null when adding a new one. */
    public ?Bill $bill = null;

    public string $name = '';

    public string $category = 'utilities';

    public string $amount = '';

    public string $frequency = 'monthly';

    public string $due_day = '';

    public string $due_month = '';

    public string $remind_days_before = '3';

    public string $notes = '';

    public bool $is_active = true;

    public function mount(?Bill $bill = null): void
    {
        if ($bill === null) {
            return;
        }

        $this->authorize('update', $bill);

        $this->bill = $bill;
        $this->name = $bill->name;
        $this->category = $bill->category;
        $this->amount = $bill->amount;
        $this->frequency = $bill->frequency;
        $this->due_day = (string) $bill->due_day;
        $this->due_month = (string) $bill->due_month;
        $this->remind_days_before = (string) $bill->remind_days_before;
        $this->notes = (string) $bill->notes;
        $this->is_active = $bill->is_active;
    }

    public function save(): void
    {
        $data = $this->validate($this->billRules());

        // Only yearly bills have a due month. Empty optional fields are stored as NULL.
        $data['due_month'] = $data['frequency'] === 'yearly' ? $data['due_month'] : null;
        $data['notes'] = $data['notes'] ?: null;

        if ($this->bill) {
            $this->bill->update($data);
        } else {
            Auth::user()->bills()->create($data);
        }

        Flux::toast(variant: 'success', text: __('Bill saved.'));

        $this->redirectRoute('bills.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.bills.bill-form')
            ->title($this->bill ? __('Edit bill') : __('Add bill'));
    }
}
