<?php

namespace App\Http\Requests\Api\Application;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The selfie sent from the phone through an emailed link: a live camera photo only.
 */
class UploadSelfieLinkRequest extends FormRequest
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
            'captured_live' => ['accepted'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:'.UploadDocumentRequest::MAX_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'captured_live.accepted' => __('Please take your selfie with the camera. Photos from your gallery are not accepted.'),
            'file.mimes' => __('Please choose a JPG or PNG photo.'),
            'file.max' => __('This file is larger than 10 MB. Please choose a smaller one.'),
        ];
    }
}
