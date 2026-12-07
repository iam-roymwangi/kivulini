<?php

namespace App\Mail;

use App\Models\Booking;
use App\Support\NotificationRecipients;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the customer once their trip booking payment succeeds.
 */
class BookingConfirmedMail extends BrandedMail
{
    public function __construct(public Booking $booking)
    {
        $this->booking->loadMissing('event');
    }

    public function envelope(): Envelope
    {
        return $this->brandedEnvelope(
            "You're booked! {$this->booking->event->title} ({$this->booking->booking_reference})",
            new Address(NotificationRecipients::all()[0], self::SENDER_NAME),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.booking-confirmed',
            with: ['passUrl' => $this->booking->passUrl()],
        );
    }
}
