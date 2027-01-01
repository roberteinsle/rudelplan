<?php

namespace App\Mail;

use App\Services\InvitationService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Goes to an address that anyone could have entered, so it repeats nothing from the form */
class InvitationConfirmMail extends Mailable
{
    public function __construct(public readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('invitation.confirm_mail.subject', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.invitation-confirm',
            text: 'mail.invitation-confirm-text',
            with: ['days' => InvitationService::DAYS],
        );
    }
}
