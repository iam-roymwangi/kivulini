<?php

namespace App\Listeners;

use App\Events\PaymentCompleted;
use App\Mail\AdminPaymentReceivedMail;
use App\Mail\BookingConfirmedMail;
use App\Mail\MerchandiseOrderConfirmedMail;
use App\Models\Booking;
use App\Models\MerchandiseOrder;
use App\Support\NotificationRecipients;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendPaymentNotifications
{
    /**
     * Email the customer a confirmation and the admins a payment alert.
     *
     * Sending runs after the HTTP response (M-Pesa callback or status poll) has
     * been returned, so a slow or failing mail server never delays or breaks
     * payment processing.
     */
    public function handle(PaymentCompleted $event): void
    {
        $payable = $event->payable->fresh();

        $customerMail = match (true) {
            $payable instanceof Booking => new BookingConfirmedMail($payable),
            $payable instanceof MerchandiseOrder => new MerchandiseOrderConfirmedMail($payable),
            default => null,
        };

        if ($customerMail === null) {
            return;
        }

        defer(function () use ($payable, $customerMail): void {
            $this->send($payable->contact_email, $customerMail);
            $this->send(NotificationRecipients::all(), new AdminPaymentReceivedMail($payable));
        });
    }

    /**
     * @param  string|list<string>  $recipients
     */
    private function send(string|array $recipients, Mailable $mail): void
    {
        try {
            Mail::to($recipients)->send($mail);
        } catch (Throwable $exception) {
            Log::error('Failed to send payment notification email', [
                'mail' => $mail::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
