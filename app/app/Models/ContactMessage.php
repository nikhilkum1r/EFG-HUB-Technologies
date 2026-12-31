<?php

namespace App\Models;

use App\Enums\ReferralSourceEnum;
use App\Enums\SalutationEnum;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Locale;

/**
 * A message sent through the website contact form (Phase 03), handled by staff in the admin panel.
 */
#[Fillable(['salutation', 'first_name', 'last_name', 'name', 'email', 'phone', 'country', 'state', 'city', 'referral_source', 'referral_other', 'subject', 'message', 'consented_at', 'ip_address', 'handled_at', 'handled_by'])]
#[Guarded(['id'])]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'salutation' => SalutationEnum::class,
            'referral_source' => ReferralSourceEnum::class,
            'consented_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'handled_by')->withTrashed();
    }

    public function countryName(): ?string
    {
        return $this->country ? (Locale::getDisplayRegion('-'.$this->country, 'en') ?: $this->country) : null;
    }

    public function isHandled(): bool
    {
        return $this->handled_at !== null;
    }
}
