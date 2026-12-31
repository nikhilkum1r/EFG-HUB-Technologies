<?php

namespace App\Models;

use App\Enums\CurrencyEnum;
use App\Enums\DepositStatusEnum;
use Database\Factories\BankTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money on the company's bank statement, typed in by staff (there is no bank connection).
 * It credits a customer only after a second person approves it.
 */
#[Fillable(['bank_reference', 'amount', 'currency', 'value_date', 'payer_name', 'reference_text', 'status', 'account_id', 'match_note', 'reason', 'recorded_by', 'matched_by', 'approved_by', 'journal_entry_id', 'approved_at'])]
class BankTransaction extends Model
{
    /** @use HasFactory<BankTransactionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'currency' => CurrencyEnum::class,
            'value_date' => 'date',
            'status' => DepositStatusEnum::class,
            'approved_at' => 'datetime',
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
     * @return BelongsTo<JournalEntry, $this>
     */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'recorded_by')->withTrashed();
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function matcher(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'matched_by')->withTrashed();
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by')->withTrashed();
    }
}
