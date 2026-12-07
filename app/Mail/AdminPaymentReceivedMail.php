<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\MerchandiseOrder;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Alerts the admin notification addresses that a payment has come in.
 */
class AdminPaymentReceivedMail extends BrandedMail
{
    public function __construct(public Booking|MerchandiseOrder $payable)
    {
        if ($payable instanceof Booking) {
            $payable->loadMissing('event');
        } else {
            $payable->loadMissing(['merchandise' => fn ($query) => $query->withTrashed()]);
        }
    }

    public function envelope(): Envelope
    {
        $amount = 'KES '.number_format((float) $this->payable->total_price);

        $subject = $this->payable instanceof Booking
            ? "New booking paid: {$amount} for {$this->payable->event?->title}"
            : "New merch order paid: {$amount} for {$this->payable->merchandise?->name}";

        return $this->brandedEnvelope(
            $subject,
            new Address($this->payable->contact_email, $this->payable->contact_name),
        );
    }

    public function content(): Content
    {
        $isBooking = $this->payable instanceof Booking;

        return new Content(
            view: 'mail.admin-payment-received',
            with: [
                'isBooking' => $isBooking,
                'reference' => $isBooking ? $this->payable->booking_reference : $this->payable->order_reference,
                'itemName' => $isBooking ? $this->payable->event?->title : $this->payable->merchandise?->name,
                'itemDetail' => $isBooking
                    ? trim(($this->payable->tier_name ? $this->payable->tier_name.' · ' : '').$this->payable->quantity.' '.str('ticket')->plural($this->payable->quantity))
                    : trim(collect([$this->payable->size, $this->payable->color])->filter()->implode(' / ').' × '.$this->payable->quantity, ' ×'),
                'adminUrl' => $isBooking
                    ? route('admin.bookings.show', $this->payable)
                    : route('admin.orders.show', $this->payable),
            ],
        );
    }
}
