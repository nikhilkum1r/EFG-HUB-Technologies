<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Which account the money belongs to, and why. The route's permission middleware authorises it. */
class MatchDepositRequest extends FormRequest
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
            'account_key' => ['required', 'string', 'max:20'],
            'note' => ['required', 'string', 'max:1000'],
        ];
    }
}
