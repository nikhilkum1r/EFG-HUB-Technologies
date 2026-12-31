<?php

namespace App\Models;

use App\Enums\CurrencyEnum;
use App\Enums\LedgerAccountTypeEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the chart of accounts: a company account, or what is owed on one customer account.
 */
#[Fillable(['code', 'name', 'type', 'account_id', 'currency'])]
class LedgerAccount extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LedgerAccountTypeEnum::class,
            'currency' => CurrencyEnum::class,
        ];
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
