<?php

namespace App\Http\Requests\Admin;

use App\Enums\CurrencyEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The bank statement balance of one day. The route's permission middleware authorises it. */
class ReconciliationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'statement_date' => ['required', 'date', 'before_or_equal:'.now()->forViewer()->toDateString()],
            'currency' => ['required', Rule::enum(CurrencyEnum::class)],
            'statement_balance' => ['required', 'regex:/^-?\d{1,13}(\.\d{1,2})?$/'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
