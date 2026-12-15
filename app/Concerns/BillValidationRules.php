<?php

namespace App\Concerns;

use App\Models\Bill;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

trait BillValidationRules
{
    /**
     * Get the validation rules for adding or editing a bill.
     *
     * @return array<string, array<int, In|string>>
     */
    protected function billRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Bill::CATEGORIES)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'frequency' => ['required', Rule::in(Bill::FREQUENCIES)],
            'due_day' => ['required', 'integer', 'between:1,31'],
            'due_month' => ['nullable', 'required_if:frequency,yearly', 'integer', 'between:1,12'],
            'remind_days_before' => ['required', 'integer', 'between:0,30'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }
}
