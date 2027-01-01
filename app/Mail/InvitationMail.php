<?php

namespace App\Mail;

use App\Services\InvitationService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvitationMail extends Mailable
{
    public function __construct(public readonly string $firstName, public readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('invitation.mail.subject', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.invitation',
            text: 'mail.invitation-text',
            with: ['days' => InvitationService::DAYS],
        );
    }
}
