<?php

namespace App\Mail;

use App\Enums\ApplicationStatusEnum;
use App\Repositories\BrandingSettingRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a customer what the review decided: more information needed, approved or declined.
 * The internal reason for a decision is never sent.
 */
class ApplicationStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $customerName,
        public readonly string $reference,
        public readonly ApplicationStatusEnum $status,
        public readonly ?string $requestMessage = null,
        public readonly ?string $accountNumber = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->status) {
            ApplicationStatusEnum::Approved => 'Your account is open',
            ApplicationStatusEnum::Declined => 'The outcome of your application',
            default => 'More information is needed',
        };

        return new Envelope(subject: $subject.' – '.$this->reference.' – '.BrandingSettingRepository::config()['site_name']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.application-status', with: [
            'siteName' => BrandingSettingRepository::config()['site_name'],
        ]);
    }
}
