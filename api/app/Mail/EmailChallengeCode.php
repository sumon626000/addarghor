<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EmailChallengeCode extends Mailable implements ShouldBeEncrypted
{
    use Queueable;

    public function __construct(private readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('full.email_subject'));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.email-challenge', with: ['code' => $this->code]);
    }
}
