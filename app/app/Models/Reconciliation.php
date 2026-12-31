<?php

namespace App\Models;

use App\Enums\CurrencyEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The bank statement balance of one day compared with the ledger, approved by a second person.
 */
#[Fillable(['statement_date', 'currency', 'statement_balance', 'ledger_bank_balance', 'customer_liabilities', 'adjustments', 'unposted', 'difference', 'note', 'prepared_by', 'approved_by', 'approved_at'])]
class Reconciliation extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'statement_date' => 'date',
            'currency' => CurrencyEnum::class,
            'statement_balance' => 'decimal:4',
            'ledger_bank_balance' => 'decimal:4',
            'customer_liabilities' => 'decimal:4',
            'adjustments' => 'decimal:4',
            'unposted' => 'decimal:4',
            'difference' => 'decimal:4',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'prepared_by')->withTrashed();
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by')->withTrashed();
    }
}
