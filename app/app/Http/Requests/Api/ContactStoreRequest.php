<?php

namespace App\Http\Requests\Api;

use App\Enums\ReferralSourceEnum;
use App\Enums\SalutationEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactStoreRequest extends FormRequest
{
    /**
     * The website contact form is open to every visitor (rate-limited by `throttle:contact`).
     */
    public function authorize(): bool
    {
        return true;
    }

    /** Refuses links and markup in the fields repeated in the auto-response, so the form cannot be used to mail them to strangers. */
    private const NO_LINKS = 'not_regex:~(https?:|www\.|[<>/@])~i';

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'salutation' => ['required', Rule::enum(SalutationEnum::class)],
            'first_name' => ['required', 'string', 'max:60', self::NO_LINKS],
            'last_name' => ['required', 'string', 'max:60', self::NO_LINKS],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()\-]{5,30}$/'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'referral_source' => ['nullable', Rule::enum(ReferralSourceEnum::class)],
            'referral_other' => ['nullable', 'string', 'max:150'],
            'message' => ['nullable', 'string', 'max:5000'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first_name.not_regex' => __('Please enter your name without links or symbols.'),
            'last_name.not_regex' => __('Please enter your name without links or symbols.'),
            'phone.regex' => __('Please enter a phone number, for example +41793216598.'),
            'consent.accepted' => __('Please confirm that you have read the legal note.'),
        ];
    }
}
