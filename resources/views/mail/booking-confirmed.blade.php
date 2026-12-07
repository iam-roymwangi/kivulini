@extends('mail.layouts.branded')

@section('title', 'Booking confirmed')
@section('badge', 'Confirmed')
@section('preheader', "Payment received for {$booking->event->title}. Your trip pass is ready to download.")

@section('content')
    <p style="margin:0 0 6px; font-size:12px; font-weight:bold; letter-spacing:2px; text-transform:uppercase; color:#c98a1b;">You're going on an adventure</p>
    <h1 style="margin:0 0 14px; font-family:Georgia, 'Times New Roman', serif; font-size:26px; line-height:1.25; color:#0f2e25;">{{ $booking->event->title }}</h1>
    <p style="margin:0 0 22px; font-size:15px; line-height:1.6; color:#3d4a43;">
        Hi {{ \Illuminate\Support\Str::before(trim($booking->contact_name), ' ') ?: $booking->contact_name }}, your M-Pesa payment has been received and your spot is confirmed. Download your trip pass below and keep it handy on the day.
    </p>

    @include('mail.partials.rows', ['rows' => [
        'Booking ref' => $booking->booking_reference,
        'Departs' => $booking->event->start_date?->format('D, j M Y · g:i A'),
        'Pickup' => $booking->event->pickup_location,
        'Destination' => $booking->event->location,
        'Ticket' => trim(($booking->tier_name ? $booking->tier_name.' × ' : '').$booking->quantity.' '.\Illuminate\Support\Str::plural('traveller', $booking->quantity)),
        'Amount paid' => 'KES '.number_format((float) $booking->total_price),
        'M-Pesa receipt' => $booking->payment_reference,
    ]])

    @include('mail.partials.button', ['url' => $passUrl, 'label' => 'Download your trip pass'])

    <p style="margin:0 0 8px; font-size:13px; line-height:1.6; color:#6f6450;">
        <strong style="color:#0f2e25;">Good to know:</strong> arrive at the pickup point 30 minutes before departure and bring a valid ID. Reply to this email if you have any questions.
    </p>
@endsection
