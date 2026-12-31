<?php

namespace App\Http\Requests\Admin;

use App\Enums\CurrencyEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A transaction read off the bank statement. The route's permission middleware authorises it. */
class BankTransactionRequest extends FormRequest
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
            'bank_reference' => ['required', 'string', 'max:100', 'unique:bank_transactions,bank_reference'],
            'amount' => ['required', 'regex:/^\d{1,13}(\.\d{1,2})?$/', 'gt:0'],
            'currency' => ['required', Rule::enum(CurrencyEnum::class)],
            'value_date' => ['required', 'date', 'before_or_equal:'.now()->forViewer()->toDateString()],
            'payer_name' => ['required', 'string', 'max:150'],
            'reference_text' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bank_reference.unique' => __('This bank transaction is already recorded.'),
        ];
    }
}
