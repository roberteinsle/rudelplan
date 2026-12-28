<?php

namespace App\Mail;

use App\Services\AdminAccountService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminLoginLinkMail extends Mailable
{
    public function __construct(public readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('admin.mail.subject', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.admin-link',
            text: 'mail.admin-link-text',
            with: ['minutes' => AdminAccountService::MINUTES],
        );
    }
}
