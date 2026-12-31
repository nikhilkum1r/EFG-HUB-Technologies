<?php

namespace App\Http\Requests\Admin;

use Illuminate\Support\Arr;

/**
 * Corrected figures of a rejected transaction. The bank transaction ID stays; why is required.
 */
class CorrectBankTransactionRequest extends BankTransactionRequest
{
    public function rules(): array
    {
        return [
            ...Arr::except(parent::rules(), 'bank_reference'),
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
