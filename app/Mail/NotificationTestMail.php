<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Confirms from the admin panel that notification emails are delivered.
 */
class NotificationTestMail extends BrandedMail
{
    public function envelope(): Envelope
    {
        return $this->brandedEnvelope('Test: Kivulini notifications are working');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.notification-test');
    }
}
