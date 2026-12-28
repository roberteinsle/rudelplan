<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent from the admin area to check the SMTP settings */
class TestMail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: __('admin.test_mail.subject', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.test-text');
    }
}
