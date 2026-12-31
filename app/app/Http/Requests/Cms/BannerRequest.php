<?php

namespace App\Http\Requests\Cms;

use App\Enums\BannerPositionEnum;
use App\Enums\BannerSegmentEnum;
use App\Enums\StatusEnum;
use App\Support\AdminPermissions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Create and edit a banner (same rules for both). No SVG: it can carry scripts.
 */
class BannerRequest extends FormRequest
{
    /**
     * The admin needs the permission this route asks for (AdminPermissions::forRoute()).
     */
    public function authorize(): bool
    {
        $permission = AdminPermissions::forRoute($this->route()?->getName());

        return $permission !== null && ($this->user('admin')?->can($permission) ?? false);
    }

    /** The date-time fields are typed in the staff member's zone and stored in UTC. */
    protected function prepareForValidation(): void
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value) === 1) {
                $this->merge([$field => Carbon::parse($value, config('app.display_timezone'))->utc()->toDateTimeString()]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'button_text' => ['nullable', 'string', 'max:60'],
            'link_url' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'position' => ['required', Rule::enum(BannerPositionEnum::class)],
            'segment' => ['required', Rule::enum(BannerSegmentEnum::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', Rule::enum(StatusEnum::class)],
        ];
    }
}
