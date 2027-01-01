<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the operator about a request. Everything but the name stays in the admin area. */
class InvitationRequestedMail extends Mailable
{
    public readonly string $url;

    public function __construct(public readonly string $fullName)
    {
        $this->url = rtrim((string) config('app.url'), '/').route('filament.admin.resources.einladungen.index', [], false);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('invitation.requested_mail.subject', ['name' => $this->fullName, 'app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.invitation-requested', text: 'mail.invitation-requested-text');
    }
}
