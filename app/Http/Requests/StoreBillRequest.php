<?php

namespace App\Http\Requests;

use App\Concerns\BillValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\In;

/**
 * Validates a new bill sent to the API, with the same rules as the add-bill form.
 */
class StoreBillRequest extends FormRequest
{
    use BillValidationRules;

    /**
     * Any signed-in user can add bills to their own account.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Fill in the optional fields the API client left out.
     */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['remind_days_before' => 3, 'is_active' => true]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, In|string>>
     */
    public function rules(): array
    {
        return $this->billRules();
    }
}
