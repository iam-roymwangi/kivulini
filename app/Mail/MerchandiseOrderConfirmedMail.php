<?php

namespace App\Mail;

use App\Models\MerchandiseOrder;
use App\Support\NotificationRecipients;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent to the customer once their merchandise order payment succeeds.
 */
class MerchandiseOrderConfirmedMail extends BrandedMail
{
    public function __construct(public MerchandiseOrder $order)
    {
        $this->order->loadMissing(['merchandise' => fn ($query) => $query->withTrashed()]);
    }

    public function envelope(): Envelope
    {
        return $this->brandedEnvelope(
            "Order confirmed: {$this->order->order_reference}",
            new Address(NotificationRecipients::all()[0], self::SENDER_NAME),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order-confirmed');
    }
}
