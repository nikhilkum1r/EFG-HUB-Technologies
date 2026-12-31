<?php

namespace App\Repositories;

use App\Enums\LedgerRequestStatusEnum;
use App\Models\LedgerRequest;
use Illuminate\Database\Eloquent\Collection;

class LedgerRequestRepository extends Repository
{
    public static function model(): string
    {
        return LedgerRequest::class;
    }

    /**
     * Requests nobody has decided yet, oldest first; of one account or of all.
     *
     * @return Collection<int, LedgerRequest>
     */
    public static function pending(?int $accountId = null): Collection
    {
        return static::query()
            ->with(['account.user', 'journalEntry.lines', 'requester'])
            ->where('status', LedgerRequestStatusEnum::Pending)
            ->when($accountId, fn ($query) => $query->where('account_id', $accountId))
            ->oldest('id')
            ->get();
    }
}
