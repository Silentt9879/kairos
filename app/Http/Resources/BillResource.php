<?php

namespace App\Http\Resources;

use App\Models\Bill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The JSON shape of a bill in the API.
 *
 * @mixin Bill
 */
class BillResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => $this->category,
            'amount' => $this->amount, // a string such as "129.00", so no floating-point rounding
            'frequency' => $this->frequency,
            'due_day' => $this->due_day,
            'due_month' => $this->due_month,
            'remind_days_before' => $this->remind_days_before,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'next_due_date' => $this->is_active ? $this->nextDueDate()->toDateString() : null,
            'status' => $this->status(),
        ];
    }
}
