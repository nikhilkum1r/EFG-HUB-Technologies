<?php

namespace App\Models;

use App\Enums\AccountStatusEnum;
use App\Enums\AccountTypeEnum;
use App\Enums\CurrencyEnum;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer's account, opened when their application is approved. Balances come from the ledger (Phase 08).
 */
#[Fillable(['user_id', 'account_application_id', 'account_number', 'payment_reference', 'type', 'currency', 'status', 'opened_at'])]
#[Guarded(['id'])]
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AccountTypeEnum::class,
            'currency' => CurrencyEnum::class,
            'status' => AccountStatusEnum::class,
            'opened_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The application the account was opened from.
     *
     * @return BelongsTo<AccountApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(AccountApplication::class, 'account_application_id');
    }

    /**
     * @return HasMany<AccountHold, $this>
     */
    public function holds(): HasMany
    {
        return $this->hasMany(AccountHold::class);
    }
}
