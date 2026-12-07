<?php

use App\Mail\AdminPaymentReceivedMail;
use App\Mail\BookingConfirmedMail;
use App\Mail\MerchandiseOrderConfirmedMail;
use App\Models\Booking;
use App\Models\Event;
use App\Models\MerchandiseOrder;
use App\Models\MpesaTransaction;
use App\Support\NotificationRecipients;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(fn () => Mail::fake());

/**
 * @return array<string, mixed>
 */
function paymentCallback(string $checkoutRequestId, int $amount, int $resultCode = 0): array
{
    return ['Body' => ['stkCallback' => [
        'MerchantRequestID' => 'mr-123',
        'CheckoutRequestID' => $checkoutRequestId,
        'ResultCode' => $resultCode,
        'ResultDesc' => $resultCode === 0 ? 'Processed successfully.' : 'Request cancelled by user',
        'CallbackMetadata' => $resultCode === 0 ? ['Item' => [
            ['Name' => 'Amount', 'Value' => $amount],
            ['Name' => 'MpesaReceiptNumber', 'Value' => 'TKL9XYZ123'],
        ]] : [],
    ]]];
}

function pendingBookingPayment(): MpesaTransaction
{
    $event = Event::factory()->create(['title' => 'Hell\'s Gate Cycling Trip', 'capacity' => 10, 'booked_slots' => 2]);
    $booking = Booking::factory()->create([
        'event_id' => $event->id,
        'contact_name' => 'Wanjiru Kamau',
        'contact_email' => 'wanjiru@example.com',
        'quantity' => 2,
        'tier_name' => 'VIP',
        'total_price' => 7000,
    ]);

    return MpesaTransaction::factory()->create([
        'payable_type' => $booking->getMorphClass(),
        'payable_id' => $booking->id,
        'amount' => 7000,
    ]);
}

test('a paid booking emails the customer and every notification address', function () {
    NotificationRecipients::save(['owner@kivulini.test', 'ops@kivulini.test']);
    $transaction = pendingBookingPayment();

    $this->postJson('/webhooks/mpesa/stk/test-callback-secret', paymentCallback($transaction->checkout_request_id, 7000))
        ->assertOk();

    Mail::assertSent(BookingConfirmedMail::class, fn (BookingConfirmedMail $mail) => $mail->hasTo('wanjiru@example.com')
        && $mail->booking->is($transaction->payable));
    Mail::assertSent(AdminPaymentReceivedMail::class, fn (AdminPaymentReceivedMail $mail) => $mail->hasTo('owner@kivulini.test')
        && $mail->hasTo('ops@kivulini.test')
        && $mail->hasReplyTo('wanjiru@example.com'));
});

test('a repeated callback for the same payment does not email again', function () {
    $transaction = pendingBookingPayment();

    $this->postJson('/webhooks/mpesa/stk/test-callback-secret', paymentCallback($transaction->checkout_request_id, 7000));
    $this->postJson('/webhooks/mpesa/stk/test-callback-secret', paymentCallback($transaction->checkout_request_id, 7000));

    Mail::assertSentCount(2);
});

test('a cancelled or mismatched payment sends no emails', function (int $resultCode, int $amount) {
    $transaction = pendingBookingPayment();

    $this->postJson('/webhooks/mpesa/stk/test-callback-secret', paymentCallback($transaction->checkout_request_id, $amount, $resultCode));

    expect($transaction->payable->fresh()->payment_status)->toBe('failed');
    Mail::assertNothingSent();
})->with([
    'cancelled by customer' => [1032, 7000],
    'wrong amount' => [0, 1],
]);

test('a paid merchandise order emails the customer and admins', function () {
    $order = MerchandiseOrder::factory()->create(['contact_email' => 'buyer@example.com', 'quantity' => 1, 'total_price' => 1500]);
    $transaction = MpesaTransaction::factory()->create([
        'payable_type' => $order->getMorphClass(),
        'payable_id' => $order->id,
        'amount' => 1500,
    ]);

    $this->postJson('/webhooks/mpesa/stk/test-callback-secret', paymentCallback($transaction->checkout_request_id, 1500));

    Mail::assertSent(MerchandiseOrderConfirmedMail::class, fn ($mail) => $mail->hasTo('buyer@example.com'));
    Mail::assertSent(AdminPaymentReceivedMail::class, fn ($mail) => $mail->hasTo(NotificationRecipients::default()));
});

test('booking confirmation email shows the trip details and pass link', function () {
    $booking = Booking::factory()->create([
        'quantity' => 2,
        'tier_name' => 'VIP',
        'total_price' => 7000,
        'payment_status' => 'paid',
        'payment_reference' => 'TKL9XYZ123',
    ]);

    $mail = new BookingConfirmedMail($booking);

    $mail->assertHasSubject("You're booked! {$booking->event->title} ({$booking->booking_reference})");
    $mail->assertSeeInHtml('Kivulini Adventures');
    $mail->assertSeeInHtml($booking->booking_reference);
    $mail->assertSeeInHtml('VIP × 2 travellers');
    $mail->assertSeeInHtml('KES 7,000');
    $mail->assertSeeInHtml('TKL9XYZ123');
    $mail->assertSeeInHtml(e($booking->passUrl()), false);
    $this->get($booking->passUrl())->assertOk();
});

test('admin payment email links to the booking in the admin panel', function () {
    $booking = Booking::factory()->create(['total_price' => 3000, 'payment_status' => 'paid']);

    $mail = new AdminPaymentReceivedMail($booking);

    $mail->assertSeeInHtml('KES 3,000');
    $mail->assertSeeInHtml($booking->contact_phone);
    $mail->assertSeeInHtml(route('admin.bookings.show', $booking));
});

test('payment emails are sent as Kivulini Adventures', function () {
    $mail = new BookingConfirmedMail(Booking::factory()->create());

    $mail->assertFrom(config('mail.from.address'), 'Kivulini Adventures');
});
