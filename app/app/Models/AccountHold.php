<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money on an account that may not be used until the hold is released. A hold is never deleted.
 */
#[Fillable(['account_id', 'amount', 'reason', 'placed_by', 'released_at', 'released_by', 'release_reason'])]
class AccountHold extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'released_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function placedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'placed_by')->withTrashed();
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'released_by')->withTrashed();
    }
}
