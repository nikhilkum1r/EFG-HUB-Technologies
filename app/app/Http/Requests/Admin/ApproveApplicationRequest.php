<?php

namespace App\Http\Requests\Admin;

use App\Enums\CurrencyEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Approval: the reason and the currency of the new account. The route's permission middleware authorises it. */
class ApproveApplicationRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:1000'],
            'currency' => ['required', Rule::enum(CurrencyEnum::class)],
        ];
    }
}
