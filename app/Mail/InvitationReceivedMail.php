<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the person that the request is there and who decides about it */
class InvitationReceivedMail extends Mailable
{
    public readonly string $body;

    public function __construct(public readonly string $firstName, ?string $operator)
    {
        $this->body = $operator === null
            ? __('invitation.received_mail.text_neutral')
            : __('invitation.received_mail.text', ['operator' => $operator]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('invitation.received_mail.subject', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.invitation-received', text: 'mail.invitation-received-text');
    }
}
