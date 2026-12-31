<?php

namespace App\Repositories;

use App\Enums\EntryDirectionEnum;
use App\Enums\JournalTypeEnum;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Journals and their lines. Read and append only.
 */
class JournalEntryRepository extends Repository
{
    public static function model(): string
    {
        return JournalEntry::class;
    }

    public static function update(Model $model, array $data): Model
    {
        throw new LogicException('Ledger records are permanent and cannot be changed.');
    }

    public static function delete(int $primaryKey): bool
    {
        throw new LogicException('Ledger records are permanent and cannot be deleted.');
    }

    public static function findByKey(string $idempotencyKey): ?JournalEntry
    {
        return JournalEntry::query()->where('idempotency_key', $idempotencyKey)->first();
    }

    /** A customer account's balance: its credits less its debits. Never stored. */
    public static function balance(int $accountId, ?CarbonInterface $before = null): BigDecimal
    {
        $totals = JournalLine::query()
            ->where('account_id', $accountId)
            ->when($before, fn ($query) => $query->whereHas('entry', fn ($entry) => $entry->where('created_at', '<', $before)))
            ->groupBy('direction')
            ->selectRaw('direction, sum(amount) as total')
            ->toBase()
            ->pluck('total', 'direction');

        // Rounding only matters on SQLite (tests); MySQL sums DECIMAL exactly.
        $total = fn (EntryDirectionEnum $direction): BigDecimal => BigDecimal::of((string) ($totals[$direction->value] ?? '0'))->toScale(4, RoundingMode::HalfUp);

        return $total(EntryDirectionEnum::Credit)->minus($total(EntryDirectionEnum::Debit));
    }

    /**
     * Debits less credits on a set of ledger accounts, e.g. the company bank account of a currency.
     *
     * @param  \Closure(Builder<LedgerAccount>): mixed  $accounts
     */
    public static function netDebit(\Closure $accounts): BigDecimal
    {
        $totals = JournalLine::query()->whereHas('ledgerAccount', $accounts)->groupBy('direction')->selectRaw('direction, sum(amount) as total')->toBase()->pluck('total', 'direction');
        $total = fn (EntryDirectionEnum $direction): BigDecimal => BigDecimal::of((string) ($totals[$direction->value] ?? '0'))->toScale(4, RoundingMode::HalfUp);

        return $total(EntryDirectionEnum::Debit)->minus($total(EntryDirectionEnum::Credit));
    }

    /**
     * The lines on one customer account in a period, filtered by journal type, with their journals.
     *
     * @return Builder<JournalLine>
     */
    public static function customerLines(int $accountId, ?CarbonInterface $from = null, ?CarbonInterface $to = null, ?JournalTypeEnum $type = null): Builder
    {
        return JournalLine::query()
            ->where('account_id', $accountId)
            ->whereHas('entry', fn ($entry) => $entry
                ->when($from, fn ($query) => $query->where('created_at', '>=', $from))
                ->when($to, fn ($query) => $query->where('created_at', '<=', $to))
                ->when($type, fn ($query) => $query->where('type', $type)))
            ->with('entry.reversal');
    }

    /** The lines on one customer account, newest first, with their journals. */
    public static function statement(int $accountId, int $perPage = 25): LengthAwarePaginator
    {
        return JournalLine::query()
            ->where('account_id', $accountId)
            ->with(['entry.poster', 'entry.approver', 'entry.reversal', 'entry.reverses'])
            ->latest('journal_entry_id')
            ->latest('id')
            ->paginate($perPage);
    }
}
