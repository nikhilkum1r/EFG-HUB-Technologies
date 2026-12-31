<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** The company account customers pay into. The route's permission middleware authorises it. */
class BankDetailsRequest extends FormRequest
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
            'bank_beneficiary' => ['required', 'string', 'max:150'],
            'bank_name' => ['required', 'string', 'max:150'],
            'bank_iban' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9 ]+$/', $this->ibanCheckDigits(...)],
            'bank_bic' => ['nullable', 'string', 'max:11', 'alpha_num'],
        ];
    }

    /**
     * A mistyped IBAN would send customers' money elsewhere. Anything that starts like an IBAN
     * must pass the ISO 13616 check digits; other account numbers are left alone.
     */
    private function ibanCheckDigits(string $attribute, mixed $value, Closure $fail): void
    {
        $iban = strtoupper(str_replace(' ', '', (string) $value));

        if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]+$/', $iban) !== 1) {
            return;
        }

        $remainder = 0;

        foreach (str_split(substr($iban, 4).substr($iban, 0, 4)) as $character) {
            $digits = (string) base_convert($character, 36, 10);
            $remainder = (int) ($remainder.$digits) % 97;
        }

        if ($remainder !== 1) {
            $fail(__('This IBAN is not valid. Please check it against the bank\'s letter.'));
        }
    }
}
