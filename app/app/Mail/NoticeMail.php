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
 * A short notice with the same words as the in-app notification.
 */
class NoticeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $customerName,
        public readonly string $title,
        public readonly string $body,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title.' – '.BrandingSettingRepository::config()['site_name']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notice', with: [
            'siteName' => BrandingSettingRepository::config()['site_name'],
        ]);
    }
}
