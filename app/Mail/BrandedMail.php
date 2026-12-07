<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Base for Kivulini-branded emails: always sent as "Kivulini Adventures"
 * regardless of MAIL_FROM_NAME / APP_NAME.
 */
abstract class BrandedMail extends Mailable
{
    use Queueable, SerializesModels;

    public const SENDER_NAME = 'Kivulini Adventures';

    protected function brandedEnvelope(string $subject, ?Address $replyTo = null): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), self::SENDER_NAME),
            replyTo: $replyTo ? [$replyTo] : [],
            subject: $subject,
        );
    }
}
