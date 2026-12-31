<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A one-time link emailed to the customer so they can take the selfie on their phone.
 * Only the SHA-256 hash of the token is stored.
 */
#[Fillable(['account_application_id', 'token_hash', 'expires_at', 'used_at'])]
#[Guarded(['id'])]
class SelfieLink extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AccountApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AccountApplication::class, 'account_application_id');
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
