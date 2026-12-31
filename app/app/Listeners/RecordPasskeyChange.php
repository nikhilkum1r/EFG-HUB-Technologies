<?php

namespace App\Listeners;

use App\Mail\PasskeyChangedMail;
use App\Repositories\AuditLogRepository;
use Illuminate\Support\Facades\Mail;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;

/**
 * A passkey added or removed is audited and the customer is told by email (Phase 05).
 */
class RecordPasskeyChange
{
    public function handle(PasskeyRegistered|PasskeyDeleted $event): void
    {
        $added = $event instanceof PasskeyRegistered;

        AuditLogRepository::recordUser($added ? 'user.passkey_added' : 'user.passkey_removed', $event->user, meta: ['passkey' => $event->passkey->name]);
        Mail::to($event->user->email)->queue(new PasskeyChangedMail($event->user->name, $event->passkey->name, $added));
    }
}
