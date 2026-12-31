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
 * Sent when a customer signs and submits their account application.
 */
class ApplicationSubmittedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, string>  $documentLabels  What was uploaded with this application, in upload order (e.g. "ID document — front").
     */
    public function __construct(
        public readonly string $customerName,
        public readonly string $reference,
        public readonly string $accountType,
        public readonly array $documentLabels = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Acknowledgement of Your Application '.$this->reference.' – KYC Documentation Received – '.BrandingSettingRepository::config()['site_name']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.application-submitted');
    }
}
