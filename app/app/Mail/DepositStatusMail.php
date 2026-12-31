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
 * Tells a customer that a deposit was credited, or that a credited deposit was reversed.
 */
class DepositStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $customerName,
        public readonly string $amount,
        public readonly string $bankReference,
        public readonly bool $reversed = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->reversed ? 'A deposit was reversed' : 'Your deposit has arrived').' – '.BrandingSettingRepository::config()['site_name']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.deposit-status', with: [
            'siteName' => BrandingSettingRepository::config()['site_name'],
        ]);
    }
}
