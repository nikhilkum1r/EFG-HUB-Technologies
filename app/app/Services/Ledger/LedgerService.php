<?php

namespace App\Services\Ledger;

use App\Enums\EntryDirectionEnum;
use App\Enums\JournalTypeEnum;
use App\Models\Account;
use App\Models\AccountHold;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Repositories\AccountRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\JournalEntryRepository;
use App\Repositories\LedgerAccountRepository;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The only writer of the ledger (SPEC §12). Every journal balances per currency, is posted
 * once per idempotency key, and is never changed afterwards. Customer accounts are locked
 * while their balance is checked, so two postings cannot both spend the same money.
 */
class LedgerService
{
    /**
     * @param  array<int, array{ledger_account: LedgerAccount, direction: EntryDirectionEnum, amount: string}>  $lines
     *
     * @throws LedgerException
     */
    public function post(
        JournalTypeEnum $type,
        string $description,
        array $lines,
        string $idempotencyKey,
        int $adminId,
        ?string $reason = null,
        ?string $externalReference = null,
        ?Model $source = null,
        ?JournalEntry $reverses = null,
        ?int $approvedBy = null,
    ): JournalEntry {
        $this->assertBalanced($lines);

        return DB::transaction(function () use ($type, $description, $lines, $idempotencyKey, $adminId, $reason, $externalReference, $source, $reverses, $approvedBy): JournalEntry {
            $accounts = $this->lockAccounts(array_filter(array_map(fn (array $line): ?int => $line['ledger_account']->account_id, $lines)));

            // Checked under the lock: the same source posted again returns the first journal.
            if ($existing = JournalEntryRepository::findByKey($idempotencyKey)) {
                return $existing;
            }

            $this->assertCovered($type, $lines, $accounts);

            $entry = JournalEntry::query()->create([
                'reference' => 'JNL-'.Str::upper(Str::random(10)),
                'type' => $type,
                'description' => $description,
                'reason' => $reason,
                'external_reference' => $externalReference,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'idempotency_key' => $idempotencyKey,
                'reverses_journal_entry_id' => $reverses?->id,
                'posted_by' => $adminId,
                'approved_by' => $approvedBy,
            ]);

            foreach ($lines as $line) {
                $entry->lines()->create([
                    'ledger_account_id' => $line['ledger_account']->id,
                    'account_id' => $line['ledger_account']->account_id,
                    'direction' => $line['direction'],
                    'amount' => $line['amount'],
                    'currency' => $line['ledger_account']->currency->value,
                ]);
            }

            AuditLogRepository::record('ledger.'.$type->value, $entry, meta: ['reference' => $entry->reference], reason: $reason);

            return $entry;
        });
    }

    /** A bank transaction a second person approved: the company's bank and the customer's account both go up. */
    public function deposit(BankTransaction $transaction, int $approvedBy): JournalEntry
    {
        $account = $transaction->account;

        return $this->post(
            JournalTypeEnum::Deposit,
            'Bank-verified deposit',
            [
                ['ledger_account' => LedgerAccountRepository::bank($account->currency), 'direction' => EntryDirectionEnum::Debit, 'amount' => (string) $transaction->amount],
                ['ledger_account' => LedgerAccountRepository::forAccount($account), 'direction' => EntryDirectionEnum::Credit, 'amount' => (string) $transaction->amount],
            ],
            'deposit:'.$transaction->id,
            $transaction->recorded_by,
            externalReference: $transaction->bank_reference,
            source: $transaction,
            approvedBy: $approvedBy,
        );
    }

    /** A manual correction of a customer balance, always with a reason. */
    public function adjust(Account $account, EntryDirectionEnum $direction, string $amount, string $reason, string $idempotencyKey, int $adminId, ?string $externalReference = null, ?int $approvedBy = null): JournalEntry
    {
        return $this->post(
            JournalTypeEnum::Adjustment,
            'Manual adjustment',
            [
                ['ledger_account' => LedgerAccountRepository::forAccount($account), 'direction' => $direction, 'amount' => $amount],
                ['ledger_account' => LedgerAccountRepository::adjustments($account->currency), 'direction' => $direction->opposite(), 'amount' => $amount],
            ],
            $idempotencyKey,
            $adminId,
            $reason,
            $externalReference,
            approvedBy: $approvedBy,
        );
    }

    /** A new journal with the opposite lines. A journal can be reversed once; a reversal cannot. */
    public function reverse(JournalEntry $original, string $reason, int $adminId, ?int $approvedBy = null): JournalEntry
    {
        if ($original->type === JournalTypeEnum::Reversal) {
            throw new LedgerException(__('A reversal cannot be reversed. Post a new adjustment instead.'));
        }

        if ($original->reversal()->exists()) {
            throw new LedgerException(__('This journal has already been reversed.'));
        }

        return $this->post(
            JournalTypeEnum::Reversal,
            'Reversal of '.$original->reference,
            $original->lines()->with('ledgerAccount')->get()->map(fn ($line): array => [
                'ledger_account' => $line->ledgerAccount,
                'direction' => $line->direction->opposite(),
                'amount' => (string) $line->amount,
            ])->all(),
            'reversal:'.$original->id,
            $adminId,
            $reason,
            reverses: $original,
            approvedBy: $approvedBy,
        );
    }

    /**
     * Money on hold reduces what is available, not the balance.
     *
     * @return array{balance: BigDecimal, held: BigDecimal, available: BigDecimal}
     */
    public function balances(Account $account): array
    {
        $balance = JournalEntryRepository::balance($account->id);
        $held = $account->holds()->whereNull('released_at')->get()
            ->reduce(fn (BigDecimal $sum, AccountHold $hold): BigDecimal => $sum->plus((string) $hold->amount), BigDecimal::zero()->toScale(4));

        return ['balance' => $balance, 'held' => $held, 'available' => $balance->minus($held)];
    }

    /**
     * @param  array<int, array{ledger_account: LedgerAccount, direction: EntryDirectionEnum, amount: string}>  $lines
     */
    private function assertBalanced(array $lines): void
    {
        $sums = [];

        foreach ($lines as $line) {
            // Whole cents, as a string: floats never enter the ledger.
            if (preg_match('/^\d{1,13}(\.\d{1,2}0{0,2})?$/', $line['amount']) !== 1 || BigDecimal::of($line['amount'])->isZero()) {
                throw new LedgerException(__('Enter an amount above zero with at most two decimals.'));
            }

            $currency = $line['ledger_account']->currency->value;
            $amount = BigDecimal::of($line['amount']);
            $sums[$currency] = ($sums[$currency] ?? BigDecimal::zero())->plus($line['direction'] === EntryDirectionEnum::Debit ? $amount : $amount->negated());
        }

        if (count($lines) < 2 || array_filter($sums, fn (BigDecimal $sum): bool => ! $sum->isZero()) !== []) {
            throw new LedgerException(__('Debits and credits must be equal.'));
        }
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, Account>
     */
    private function lockAccounts(array $ids): array
    {
        return AccountRepository::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id')->all();
    }

    /**
     * No balance goes below zero, and an adjustment cannot take money that is on hold.
     *
     * @param  array<int, array{ledger_account: LedgerAccount, direction: EntryDirectionEnum, amount: string}>  $lines
     * @param  array<int, Account>  $accounts
     */
    private function assertCovered(JournalTypeEnum $type, array $lines, array $accounts): void
    {
        foreach ($accounts as $id => $account) {
            $change = BigDecimal::zero()->toScale(4);

            foreach ($lines as $line) {
                if ($line['ledger_account']->account_id === $id) {
                    $change = $line['direction'] === EntryDirectionEnum::Credit ? $change->plus($line['amount']) : $change->minus($line['amount']);
                }
            }

            if (! $change->isNegative()) {
                continue;
            }

            $balances = $this->balances($account);
            $limit = $type === JournalTypeEnum::Adjustment ? $balances['available'] : $balances['balance'];

            if ($limit->plus($change)->isNegative()) {
                throw new LedgerException(__('Not enough money on the account.'));
            }
        }
    }
}
