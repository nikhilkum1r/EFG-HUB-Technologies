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
 * The automatic reply to someone who sent the "Connect with us" form. Their message is not repeated.
 */
class ContactReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $senderName) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'We have received your enquiry – '.BrandingSettingRepository::config()['site_name']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-received', with: [
            'siteName' => BrandingSettingRepository::config()['site_name'],
        ]);
    }
}
