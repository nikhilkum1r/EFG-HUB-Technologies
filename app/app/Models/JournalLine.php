<?php

namespace App\Models;

use App\Enums\EntryDirectionEnum;
use App\Models\Concerns\PermanentRecord;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One side of a journal. Amounts are decimal strings, never floats.
 */
#[Fillable(['journal_entry_id', 'ledger_account_id', 'account_id', 'direction', 'amount', 'currency'])]
class JournalLine extends Model
{
    use PermanentRecord;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => EntryDirectionEnum::class,
            'amount' => 'decimal:4',
        ];
    }

    /**
     * @return BelongsTo<JournalEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    /**
     * @return BelongsTo<LedgerAccount, $this>
     */
    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }
}
