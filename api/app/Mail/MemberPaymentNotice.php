<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class MemberPaymentNotice extends Mailable implements ShouldBeEncrypted
{
    use Queueable;

    public function __construct(private readonly string $heading, private readonly array $lines) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.member-payment-notice', with: ['heading' => $this->heading, 'lines' => $this->lines]);
    }
}
