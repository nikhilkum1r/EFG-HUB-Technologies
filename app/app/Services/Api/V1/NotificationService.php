<?php

namespace App\Services\Api\V1;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The customer's notification centre.
 */
class NotificationService
{
    /**
     * @return array{unread: int, notifications: array<int, array<string, mixed>>}
     */
    public function list(User $user): array
    {
        return [
            'unread' => $user->unreadNotifications()->count(),
            'notifications' => $user->notifications()->limit(50)->get()->map(fn (DatabaseNotification $notification): array => [
                'id' => $notification->id,
                'title' => $notification->data['title'],
                'body' => $notification->data['body'],
                'link' => $notification->data['link'],
                'tone' => $notification->data['tone'] ?? 'info',
                'read' => $notification->read_at !== null,
                'created_at' => $notification->created_at?->toIso8601String(),
            ])->all(),
        ];
    }

    /** One of the customer's own, or all of them. */
    public function markRead(User $user, ?string $id = null): void
    {
        $user->unreadNotifications()->when($id, fn ($query) => $query->whereKey($id))->update(['read_at' => now()]);
    }
}
