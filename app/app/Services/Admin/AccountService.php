<?php

namespace App\Services\Admin;

use App\Models\Account;
use App\Models\AccountHold;
use App\Models\LedgerRequest;
use App\Repositories\AccountRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\JournalEntryRepository;
use App\Repositories\LedgerRequestRepository;
use App\Services\Ledger\LedgerException;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Staff work on customer accounts (Phase 08): balances, statement and holds.
 * Adjustments and reversals are in LedgerRequestService.
 */
class AccountService
{
    public function __construct(private readonly LedgerService $ledgerService) {}

    /**
     * @return array{account: Account, balances: array<string, BigDecimal>, lines: LengthAwarePaginator, requests: Collection<int, LedgerRequest>}
     */
    public function show(int $id): array
    {
        $account = AccountRepository::query()->with(['user', 'holds.placedBy', 'holds.releasedBy'])->findOrFail($id);

        return [
            'account' => $account,
            'balances' => $this->ledgerService->balances($account),
            'lines' => JournalEntryRepository::statement($account->id),
            'requests' => LedgerRequestRepository::pending($account->id),
        ];
    }

    public function placeHold(int $accountId, string $amount, string $reason): array
    {
        return $this->attempt($accountId, __('Hold placed'), function () use ($accountId, $amount, $reason): void {
            DB::transaction(function () use ($accountId, $amount, $reason): void {
                $account = AccountRepository::query()->lockForUpdate()->findOrFail($accountId);

                if ($this->ledgerService->balances($account)['available']->isLessThan($amount)) {
                    throw new LedgerException(__('The hold is larger than the available balance.'));
                }

                $hold = $account->holds()->create(['amount' => $amount, 'reason' => $reason, 'placed_by' => auth('admin')->id()]);
                AuditLogRepository::record('account.hold_placed', $hold, meta: ['amount' => $amount, 'account_id' => $account->id], reason: $reason);
            });
        });
    }

    public function releaseHold(int $holdId, string $reason): array
    {
        $hold = AccountHold::query()->findOrFail($holdId);

        return $this->attempt($hold->account_id, __('Hold released'), function () use ($hold, $reason): void {
            DB::transaction(function () use ($hold, $reason): void {
                $locked = AccountHold::query()->lockForUpdate()->findOrFail($hold->id);

                if ($locked->released_at !== null) {
                    throw new LedgerException(__('This hold has already been released.'));
                }

                $locked->update(['released_at' => now(), 'released_by' => auth('admin')->id(), 'release_reason' => $reason]);
                AuditLogRepository::record('account.hold_released', $locked, meta: ['account_id' => $locked->account_id], reason: $reason);
            });
        });
    }

    /**
     * @return array{type: string, flashType: string, message: string, route: string}
     */
    private function attempt(int $accountId, string $message, \Closure $change): array
    {
        try {
            $change();
        } catch (LedgerException $refused) {
            return ['type' => 'error', 'flashType' => 'error', 'message' => $refused->getMessage(), 'route' => ''];
        }

        return ['type' => 'success', 'flashType' => 'success', 'message' => $message, 'route' => route('admin.account.show', $accountId)];
    }
}
