<?php

namespace App\Models;

use App\Enums\JournalTypeEnum;
use App\Models\Concerns\PermanentRecord;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One balanced posting. Written only by App\Services\Ledger\LedgerService.
 */
#[Fillable(['reference', 'type', 'description', 'reason', 'external_reference', 'source_type', 'source_id', 'idempotency_key', 'reverses_journal_entry_id', 'posted_by', 'approved_by'])]
class JournalEntry extends Model
{
    use PermanentRecord;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => JournalTypeEnum::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<JournalLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    /**
     * @return HasOne<JournalEntry, $this>
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_journal_entry_id');
    }

    /**
     * @return BelongsTo<JournalEntry, $this>
     */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_journal_entry_id');
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function poster(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'posted_by')->withTrashed();
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by')->withTrashed();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
