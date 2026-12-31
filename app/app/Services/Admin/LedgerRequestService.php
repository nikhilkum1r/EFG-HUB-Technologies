<?php

namespace App\Services\Admin;

use App\Enums\DepositStatusEnum;
use App\Enums\EntryDirectionEnum;
use App\Enums\JournalTypeEnum;
use App\Enums\LedgerRequestStatusEnum;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\LedgerRequest;
use App\Repositories\AccountRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\BankTransactionRepository;
use App\Repositories\JournalEntryRepository;
use App\Repositories\LedgerRequestRepository;
use App\Services\Ledger\LedgerException;
use App\Services\Ledger\LedgerService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Second-person approval (D7) of manual adjustments and reversals: one person asks,
 * another approves, and only the approval posts to the ledger.
 */
class LedgerRequestService
{
    public function __construct(private readonly LedgerService $ledgerService, private readonly DepositService $depositService) {}

    /**
     * @return Collection<int, LedgerRequest>
     */
    public function pending()
    {
        return LedgerRequestRepository::pending();
    }

    public function adjustment(int $accountId, string $direction, string $amount, string $reason, string $key, ?string $reference): array
    {
        AccountRepository::findOrFail($accountId);

        // The same form sent twice is one request.
        $request = LedgerRequestRepository::query()->createOrFirst(['idempotency_key' => $key], [
            'account_id' => $accountId,
            'direction' => EntryDirectionEnum::from($direction),
            'amount' => $amount,
            'reason' => $reason,
            'external_reference' => $reference,
            'status' => LedgerRequestStatusEnum::Pending,
            'requested_by' => auth('admin')->id(),
        ]);

        if ($request->wasRecentlyCreated) {
            AuditLogRepository::record('ledger-request.created', $request, meta: ['account_id' => $accountId, 'direction' => $direction, 'amount' => $amount], reason: $reason);
        }

        return $this->result(__('Adjustment requested. Another person must approve it.'), route('admin.account.show', $accountId));
    }

    /** Asks to reverse an adjustment from the account page; the account id only says which page to return to. */
    public function reversal(int $accountId, int $entryId, string $reason): array
    {
        $entry = JournalEntryRepository::query()->whereHas('lines', fn ($query) => $query->where('account_id', $accountId))->findOrFail($entryId);

        // A deposit is reversed on its own page, so its status and the customer's notice go with it.
        if ($entry->type === JournalTypeEnum::Deposit) {
            return $this->failed(__('Reverse a deposit from the Deposits page.'));
        }

        return $this->requestReversal($accountId, $entry, $reason, route('admin.account.show', $accountId));
    }

    /** Asks to reverse or return a confirmed deposit. */
    public function depositReversal(int $transactionId, string $reason): array
    {
        $transaction = BankTransactionRepository::query()->with('journalEntry')->findOrFail($transactionId);

        if ($transaction->status !== DepositStatusEnum::Confirmed) {
            return $this->failed(__('This is not possible in the current status.'));
        }

        return $this->requestReversal($transaction->account_id, $transaction->journalEntry, $reason, route('admin.deposit.show', $transaction->id));
    }

    public function approve(int $id): array
    {
        return $this->decide($id, function (LedgerRequest $request): array {
            $adminId = (int) auth('admin')->id();

            if ($request->requested_by === $adminId) {
                throw new LedgerException(__('Another person must approve this: you requested it.'));
            }

            $source = $request->journalEntry?->source;
            $entry = $request->journalEntry
                ? $this->ledgerService->reverse($request->journalEntry, $request->reason, $request->requested_by, $adminId)
                : $this->ledgerService->adjust($request->account, $request->direction, (string) $request->amount, $request->reason, 'adjustment:'.$request->idempotency_key, $request->requested_by, $request->external_reference, $adminId);

            $this->close($request, LedgerRequestStatusEnum::Approved, posted: $entry);

            if ($source instanceof BankTransaction) {
                $this->depositService->markReversed($source, $request->reason);
            }

            return $this->result($request->journalEntry ? __('Reversal posted') : __('Adjustment posted'), $this->page($request));
        });
    }

    /** Turns a request down, or withdraws your own. Nothing is posted. */
    public function reject(int $id, string $note): array
    {
        return $this->decide($id, function (LedgerRequest $request) use ($note): array {
            $this->close($request, LedgerRequestStatusEnum::Rejected, $note);

            return $this->result(__('Request rejected'), $this->page($request));
        });
    }

    private function requestReversal(int $accountId, JournalEntry $entry, string $reason, string $page): array
    {
        return DB::transaction(function () use ($accountId, $entry, $reason, $page): array {
            AccountRepository::query()->lockForUpdate()->findOrFail($accountId);

            if ($entry->type === JournalTypeEnum::Reversal || $entry->reversal()->exists()) {
                return $this->failed(__('This journal cannot be reversed.'));
            }

            if (LedgerRequestRepository::query()->where(['journal_entry_id' => $entry->id, 'status' => LedgerRequestStatusEnum::Pending])->exists()) {
                return $this->failed(__('A reversal is already waiting for approval.'));
            }

            $request = LedgerRequestRepository::create([
                'account_id' => $accountId,
                'journal_entry_id' => $entry->id,
                'reason' => $reason,
                'idempotency_key' => (string) Str::uuid(),
                'status' => LedgerRequestStatusEnum::Pending,
                'requested_by' => auth('admin')->id(),
            ]);

            AuditLogRepository::record('ledger-request.created', $request, meta: ['account_id' => $accountId, 'reverses' => $entry->reference], reason: $reason);

            return $this->result(__('Reversal requested. Another person must approve it.'), $page);
        });
    }

    /**
     * The row is locked while it is decided, so one request cannot be posted twice.
     *
     * @param  \Closure(LedgerRequest): array<string, string>  $decision
     */
    private function decide(int $id, \Closure $decision): array
    {
        try {
            return DB::transaction(function () use ($id, $decision): array {
                $request = LedgerRequestRepository::query()->lockForUpdate()->findOrFail($id);

                if ($request->status !== LedgerRequestStatusEnum::Pending) {
                    throw new LedgerException(__('This request has already been decided.'));
                }

                return $decision($request);
            });
        } catch (LedgerException $refused) {
            return $this->failed($refused->getMessage());
        }
    }

    private function close(LedgerRequest $request, LedgerRequestStatusEnum $status, ?string $note = null, ?JournalEntry $posted = null): void
    {
        LedgerRequestRepository::update($request, [
            'status' => $status,
            'decided_by' => auth('admin')->id(),
            'decided_at' => now(),
            'decision_note' => $note,
            'posted_journal_entry_id' => $posted?->id,
        ]);

        AuditLogRepository::record('ledger-request.'.$status->value, $request, reason: $note);
    }

    /** The page a request belongs to: the deposit for a deposit reversal, otherwise the account. */
    private function page(LedgerRequest $request): string
    {
        $source = $request->journalEntry?->source;

        return $source instanceof BankTransaction ? route('admin.deposit.show', $source->id) : route('admin.account.show', $request->account_id);
    }

    /**
     * @return array{type: string, flashType: string, message: string, route: string}
     */
    private function result(string $message, string $route): array
    {
        return ['type' => 'success', 'flashType' => 'success', 'message' => $message, 'route' => $route];
    }

    /**
     * @return array{type: string, flashType: string, message: string, route: string}
     */
    private function failed(string $message): array
    {
        return ['type' => 'error', 'flashType' => 'error', 'message' => $message, 'route' => ''];
    }
}
