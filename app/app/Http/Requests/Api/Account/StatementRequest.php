<?php

namespace App\Http\Requests\Api\Account;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * The period of a statement: at most a year.
 */
class StatementRequest extends FormRequest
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
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.$this->latestEnd()],
            'timezone' => ['nullable', 'timezone:all_with_bc'],
        ];
    }

    private function latestEnd(): string
    {
        $from = (string) $this->query('from');

        return (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1 ? Carbon::parse($from) : now())->addYear()->toDateString();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['to.before_or_equal' => __('A statement covers at most one year.')];
    }
}
