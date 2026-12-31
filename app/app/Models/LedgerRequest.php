<?php

namespace App\Models;

use App\Enums\EntryDirectionEnum;
use App\Enums\LedgerRequestStatusEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An adjustment or reversal one person asked for and another has to approve.
 * Nothing reaches the ledger until then.
 */
#[Fillable(['account_id', 'journal_entry_id', 'direction', 'amount', 'reason', 'external_reference', 'idempotency_key', 'status', 'requested_by', 'decided_by', 'decision_note', 'posted_journal_entry_id', 'decided_at'])]
class LedgerRequest extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => EntryDirectionEnum::class,
            'amount' => 'decimal:4',
            'status' => LedgerRequestStatusEnum::class,
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * The journal to reverse, when this is a reversal.
     *
     * @return BelongsTo<JournalEntry, $this>
     */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'requested_by')->withTrashed();
    }
}
