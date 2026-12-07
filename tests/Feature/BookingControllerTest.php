<?php

use App\Models\Booking;
use App\Models\Event;
use App\Models\EventQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeEvent(array $overrides = []): Event
{
    return Event::create(array_merge([
        'title' => 'Test Event',
        'slug' => 'test-event',
        'type' => 'hiking',
        'summary' => 'A test event summary.',
        'description' => 'Full description.',
        'location' => 'Nairobi, Kenya',
        'start_date' => now()->addDays(7),
        'end_date' => now()->addDays(8),
        'price' => '1500.00',
        'capacity' => 10,
        'booked_slots' => 0,
        'status' => 'published',
        'liability_waiver_text' => 'I agree to the waiver.',
    ], $overrides));
}

function validPayload(array $overrides = []): array
{
    return array_merge([
        'contact_name' => 'Jane Doe',
        'contact_email' => 'jane@example.com',
        'contact_phone' => '+254700000001',
        'quantity' => 1,
        'responses' => [],
        'consent' => [
            'agreed' => true,
            'signer_name' => 'Jane Doe',
        ],
        'payment_method' => 'mpesa',
        'mpesa_phone' => '0700000001',
        'accept_terms' => true,
    ], $overrides);
}

function fakeBookingStkPush(): void
{
    Http::preventStrayRequests();

    Http::fake([
        'https://sandbox.safaricom.co.ke/oauth/v1/generate*' => Http::response([
            'access_token' => 'test-token',
            'expires_in' => '3599',
        ]),
        'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest' => Http::response([
            'MerchantRequestID' => 'mr-123',
            'CheckoutRequestID' => 'ws_CO_BOOKING',
            'ResponseCode' => '0',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ]),
    ]);
}

// --- store() ---

test('store creates booking and returns 201 with booking reference', function () {
    fakeBookingStkPush();

    $event = makeEvent(['capacity' => 10, 'booked_slots' => 0]);

    $response = $this->postJson("/events/{$event->id}/bookings", validPayload(['quantity' => 3]));

    $response->assertStatus(201)
        ->assertJsonStructure(['booking_reference', 'booking_id', 'payment_id', 'pass_url', 'cancel_url']);

    $this->assertDatabaseHas('bookings', [
        'contact_email' => 'jane@example.com',
        'payment_status' => 'pending',
    ]);
    expect($event->fresh()->booked_slots)->toBe(3);
    expect($event->fresh()->available_slots)->toBe(7);
    expect(Booking::sole()->terms_accepted_at)->not->toBeNull();
});

test('store rejects a booking when the privacy policy and terms are not accepted', function () {
    $event = makeEvent(['capacity' => 10, 'booked_slots' => 0]);

    $this->postJson("/events/{$event->id}/bookings", validPayload(['accept_terms' => false]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('accept_terms');

    expect(Booking::count())->toBe(0)
        ->and($event->fresh()->booked_slots)->toBe(0);
});

test('store accepts optional questions left blank', function () {
    fakeBookingStkPush();

    $event = makeEvent();
    $dietary = EventQuestion::create(['event_id' => $event->id, 'question_text' => 'Dietary preference', 'type' => 'text', 'is_required' => true]);
    $medical = EventQuestion::create(['event_id' => $event->id, 'question_text' => 'Medical conditions', 'type' => 'text', 'is_required' => false]);

    $this->postJson("/events/{$event->id}/bookings", validPayload([
        'responses' => [
            ['event_question_id' => $dietary->id, 'answer' => 'Vegetarian'],
            ['event_question_id' => $medical->id, 'answer' => ''],
        ],
    ]))->assertCreated();

    expect(Booking::sole()->responses()->pluck('answer', 'event_question_id')->all())
        ->toBe([$dietary->id => 'Vegetarian']);
});

test('store returns 422 when event is sold out', function () {
    $event = makeEvent(['capacity' => 2, 'booked_slots' => 2]);

    $response = $this->postJson("/events/{$event->id}/bookings", validPayload());

    $response->assertStatus(422)
        ->assertJson(['message' => 'No slots remaining for this event.']);
});

test('store returns 422 when requested quantity exceeds available slots', function () {
    $event = makeEvent(['capacity' => 1, 'booked_slots' => 0]);

    $response = $this->postJson("/events/{$event->id}/bookings", validPayload(['quantity' => 5]));

    $response->assertStatus(422)
        ->assertJson(['message' => 'No slots remaining for this event.']);
});

test('store returns 422 validation error when required fields are missing', function () {
    $event = makeEvent();

    $response = $this->postJson("/events/{$event->id}/bookings", [
        'contact_name' => '',
        'quantity' => 1,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['contact_email', 'contact_phone']);
});

// --- downloadPass() ---

test('downloadPass returns PDF file with correct content-disposition header', function () {
    $event = makeEvent();

    $booking = Booking::create([
        'event_id' => $event->id,
        'contact_name' => 'Jane Doe',
        'contact_email' => 'jane@example.com',
        'contact_phone' => '+254700000001',
        'quantity' => 1,
        'total_price' => '1500.00',
        'payment_status' => 'paid',
    ]);

    $response = $this->get($booking->passUrl());

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', "attachment; filename=pass-{$booking->booking_reference}.pdf");
});

test('downloadPass view contains required booking and event fields', function () {
    $event = makeEvent();

    $booking = Booking::create([
        'event_id' => $event->id,
        'contact_name' => 'Jane Doe',
        'contact_email' => 'jane@example.com',
        'contact_phone' => '+254700000001',
        'quantity' => 1,
        'total_price' => '1500.00',
        'payment_status' => 'paid',
    ]);

    $html = view('bookings.pass-pdf', ['booking' => $booking])->render();

    expect($html)
        ->toContain($booking->booking_reference)
        ->toContain($event->title)
        ->toContain($event->start_date->format('D, M j Y'))
        ->toContain($event->location)
        ->toContain($booking->contact_name)
        ->toContain($booking->contact_email);
});

test('downloadPass view shows the amount paid and M-Pesa receipt', function () {
    $event = makeEvent();

    $booking = Booking::create([
        'event_id' => $event->id,
        'contact_name' => 'Jane Doe',
        'contact_email' => 'jane@example.com',
        'contact_phone' => '+254700000001',
        'quantity' => 2,
        'total_price' => '3000.00',
        'payment_status' => 'paid',
        'payment_reference' => 'SKL4ABC9XY',
    ]);

    $html = view('bookings.pass-pdf', ['booking' => $booking])->render();

    expect($html)
        ->toContain('KES 3,000')
        ->toContain('SKL4ABC9XY')
        ->toContain('Admit 2');
});

test('pass and cancel links without a valid signature are rejected', function (string $action, string $url) {
    $booking = Booking::factory()->create(['payment_status' => 'paid']);

    $url = str_replace('{id}', (string) $booking->id, $url);
    $signedForAnotherBooking = Booking::factory()->create(['payment_status' => 'paid']);

    if ($url === 'tampered') {
        $url = str_replace(
            "/bookings/{$signedForAnotherBooking->id}/",
            "/bookings/{$booking->id}/",
            $action === 'get' ? $signedForAnotherBooking->passUrl() : $signedForAnotherBooking->cancelUrl(),
        );
    }

    $response = $action === 'get' ? $this->get($url) : $this->postJson($url);

    $response->assertForbidden();
    expect($booking->fresh()->payment_status)->toBe('paid');
})->with([
    'unsigned pass' => ['get', '/bookings/{id}/pass'],
    'pass signed for another booking' => ['get', 'tampered'],
    'unsigned cancel' => ['post', '/bookings/{id}/cancel'],
    'cancel signed for another booking' => ['post', 'tampered'],
]);

test('signed pass links work on any host the site is served from', function () {
    $booking = Booking::factory()->create(['payment_status' => 'paid']);

    $path = parse_url($booking->passUrl(), PHP_URL_PATH).'?'.parse_url($booking->passUrl(), PHP_URL_QUERY);

    $this->get('https://www.kivuliniadventures.com'.$path)->assertOk();
});

// --- cancel() ---

test('cancel updates payment_status to cancelled and releases booked slots if paid', function () {
    $event = makeEvent(['capacity' => 10, 'booked_slots' => 3]);

    $booking = Booking::create([
        'event_id' => $event->id,
        'contact_name' => 'Jane Doe',
        'contact_email' => 'jane@example.com',
        'contact_phone' => '+254700000001',
        'quantity' => 2,
        'total_price' => '3000.00',
        'payment_status' => 'paid',
    ]);

    $response = $this->postJson($booking->cancelUrl());

    $response->assertStatus(200)
        ->assertJson(['message' => 'Booking cancelled successfully.']);

    expect($booking->fresh()->payment_status)->toBe('cancelled');
    expect($event->fresh()->booked_slots)->toBe(1);
});

test('cancel updates pending booking payment_status to cancelled and releases reserved slots', function () {
    $event = makeEvent(['capacity' => 10, 'booked_slots' => 2]);

    $booking = Booking::create([
        'event_id' => $event->id,
        'contact_name' => 'Jane Doe',
        'contact_email' => 'jane@example.com',
        'contact_phone' => '+254700000001',
        'quantity' => 2,
        'total_price' => '3000.00',
        'payment_status' => 'pending',
    ]);

    $response = $this->postJson($booking->cancelUrl());

    $response->assertStatus(200);
    expect($booking->fresh()->payment_status)->toBe('cancelled');
    expect($event->fresh()->booked_slots)->toBe(0);
});

test('cancel returns 422 if booking is already cancelled', function () {
    $event = makeEvent();

    $booking = Booking::create([
        'event_id' => $event->id,
        'contact_name' => 'Jane Doe',
        'contact_email' => 'jane@example.com',
        'contact_phone' => '+254700000001',
        'quantity' => 1,
        'total_price' => '1500.00',
        'payment_status' => 'cancelled',
    ]);

    $response = $this->postJson($booking->cancelUrl());

    $response->assertStatus(422)
        ->assertJson(['message' => 'Booking is already cancelled.']);
});
