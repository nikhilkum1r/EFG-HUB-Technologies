<?php

namespace App\Services;

use App\Mail\NoticeMail;
use App\Models\User;
use App\Notifications\CustomerNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Tells a customer about something: always in the notification centre, and by email too when
 * no other email is sent for it.
 */
class CustomerNotifier
{
    /**
     * @param  string  $link  A route name of the customer pages.
     * @param  string  $tone  success, warning, danger or info: how the notification centre draws it.
     */
    public static function send(User $user, string $title, string $body, string $link = 'account', bool $email = false, string $tone = 'info'): void
    {
        $user->notify(new CustomerNotification($title, $body, $link, $tone));

        if ($email) {
            Mail::to($user->email)->queue((new NoticeMail($user->name, $title, $body))->afterCommit());
        }
    }

    /**
     * Staff accept documents one after another: the customer gets one entry that lists them,
     * not one per file, until they have read it.
     */
    public static function documentAccepted(User $user, string $document): void
    {
        $unread = $user->unreadNotifications()->where('data->kind', 'documents-accepted')->first();
        $documents = array_values(array_unique([...$unread->data['documents'] ?? [], $document]));
        $data = [
            'kind' => 'documents-accepted',
            'documents' => $documents,
            'title' => count($documents) === 1 ? __('A document was accepted') : __(':count documents were accepted', ['count' => count($documents)]),
            'body' => implode(', ', $documents),
            'link' => 'account',
            'tone' => 'success',
        ];

        if ($unread) {
            $unread->forceFill(['data' => $data, 'created_at' => now()])->save();

            return;
        }

        $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => CustomerNotification::class, 'data' => $data]);
    }
}
