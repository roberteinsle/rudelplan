<?php

namespace App\Mail;

use App\Services\LoginCodeService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LoginCodeMail extends Mailable
{
    public function __construct(public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('auth.mail.subject', ['code' => $this->code, 'app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.login-code',
            text: 'mail.login-code-text',
            with: ['minutes' => LoginCodeService::MINUTES],
        );
    }
}
