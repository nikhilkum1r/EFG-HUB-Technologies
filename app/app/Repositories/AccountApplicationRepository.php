<?php

namespace App\Repositories;

use App\Enums\ApplicationStatusEnum;
use App\Models\AccountApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class AccountApplicationRepository extends Repository
{
    public static function model(): string
    {
        return AccountApplication::class;
    }

    /**
     * The customer's latest application, with its files and signature.
     */
    public static function latestFor(User $user): ?Model
    {
        return self::query()->where('user_id', $user->id)->with(['documents.media', 'signature'])->latest('id')->first();
    }

    /**
     * One of the customer's own applications; another customer's id is "not found".
     */
    public static function findOwned(User $user, int $id): ?Model
    {
        return self::query()->where('user_id', $user->id)->with(['documents.media', 'signature'])->find($id);
    }

    public static function hasOpenApplication(User $user): bool
    {
        return self::query()->where('user_id', $user->id)
            ->whereNotIn('status', [ApplicationStatusEnum::Approved->value, ApplicationStatusEnum::Declined->value])
            ->exists();
    }

    public static function findForReview(int $id): Model
    {
        return self::query()
            ->where('status', '!=', ApplicationStatusEnum::Draft->value)
            ->with(['user', 'assignee', 'account', 'documents.media', 'signature', 'notes.admin', 'statusHistories.admin'])
            ->findOrFail($id);
    }

    /** Applications staff have to act on: sent in, resubmitted or under review. */
    public static function countAwaitingReview(): int
    {
        return self::query()->whereIn('status', [ApplicationStatusEnum::Submitted->value, ApplicationStatusEnum::Resubmitted->value, ApplicationStatusEnum::UnderReview->value])->count();
    }

    /**
     * @return Collection<int, Model>
     */
    public static function search(string $term, int $limit): Collection
    {
        return self::query()
            ->where('status', '!=', ApplicationStatusEnum::Draft->value)
            ->where(fn ($query) => $query->where('reference', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->with('user')
            ->latest('submitted_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Changes the status and writes the history row: the only way a status changes.
     */
    public static function moveTo(Model $application, ApplicationStatusEnum $status, string $actorType, ?int $actorId, ?string $note = null, array $extra = []): Model
    {
        $from = $application->status;

        $application->update(['status' => $status, ...$extra]);
        $application->statusHistories()->create([
            'from_status' => $from,
            'to_status' => $status,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'note' => $note,
        ]);

        return $application;
    }
}
