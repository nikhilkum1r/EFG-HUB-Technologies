<?php

namespace App\Repositories;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Customer sign-ins in the `sessions` table (database session driver only).
 *
 * The table's `user_id` is filled from whichever guard the request used, so an admin
 * session can carry the same number as a customer. A row counts only when its payload
 * holds the customer (`web`) sign-in of that user.
 */
class SessionRepository
{
    /**
     * The customer's sessions that have not expired, newest first.
     *
     * @return Collection<int, object{id: string, ip_address: ?string, user_agent: ?string, last_activity: int}>
     */
    public static function forCustomer(int $userId): Collection
    {
        if (config('session.driver') !== 'database') {
            return new Collection;
        }

        $guardKey = Auth::guard('web')->getName();

        return self::query()
            ->where('user_id', $userId)
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
            ->orderByDesc('last_activity')
            ->get()
            ->filter(fn (object $row): bool => (int) (self::attributes($row->payload)[$guardKey] ?? 0) === $userId)
            ->values();
    }

    /**
     * @param  array<int, string>  $ids
     */
    public static function delete(array $ids): void
    {
        if ($ids !== []) {
            self::query()->whereIn('id', $ids)->delete();
        }
    }

    private static function query(): Builder
    {
        return DB::connection(config('session.connection'))->table(config('session.table', 'sessions'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function attributes(string $payload): array
    {
        try {
            $data = (string) base64_decode($payload);

            if (config('session.encrypt')) {
                $data = Crypt::decrypt($data);
            }

            $attributes = config('session.serialization') === 'json' ? json_decode($data, true) : unserialize($data, ['allowed_classes' => false]);
        } catch (\Throwable) {
            return [];
        }

        return is_array($attributes) ? $attributes : [];
    }
}
