<?php

namespace App\Mail;

use App\Repositories\BrandingSettingRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a customer that a passkey was added to or removed from their login.
 */
class PasskeyChangedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $customerName,
        public readonly string $passkeyName,
        public readonly bool $added,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->added ? 'A passkey was added' : 'A passkey was removed').' – '.BrandingSettingRepository::config()['site_name']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.passkey-changed', with: [
            'siteName' => BrandingSettingRepository::config()['site_name'],
        ]);
    }
}
