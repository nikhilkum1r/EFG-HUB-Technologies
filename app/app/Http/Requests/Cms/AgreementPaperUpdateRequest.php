<?php

namespace App\Http\Requests\Cms;

use App\Support\AdminPermissions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AgreementPaperUpdateRequest extends FormRequest
{
    /**
     * The admin needs the permission this route asks for (AdminPermissions::forRoute()).
     */
    public function authorize(): bool
    {
        $permission = AdminPermissions::forRoute($this->route()?->getName());

        return $permission !== null && ($this->user('admin')?->can($permission) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'agreement_pdf_text' => ['nullable', 'string', 'max:50000'],
            'agreement_consent_text' => ['nullable', 'string', 'max:1000'],
            'agreement_next_steps_text' => ['nullable', 'string', 'max:1000'],
            'email_next_steps_text' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
