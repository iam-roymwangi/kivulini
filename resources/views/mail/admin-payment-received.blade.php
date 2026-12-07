@extends('mail.layouts.branded')

@section('title', 'Payment received')
@section('badge', $isBooking ? 'New booking' : 'New order')
@section('preheader', 'KES '.number_format((float) $payable->total_price)." received from {$payable->contact_name}.")

@section('content')
    <p style="margin:0 0 6px; font-size:12px; font-weight:bold; letter-spacing:2px; text-transform:uppercase; color:#c98a1b;">Payment received</p>
    <h1 style="margin:0 0 18px; font-family:Georgia, 'Times New Roman', serif; font-size:30px; line-height:1.2; color:#0f2e25;">KES {{ number_format((float) $payable->total_price) }}</h1>

    @include('mail.partials.rows', ['rows' => [
        $isBooking ? 'Trip' : 'Item' => $itemName,
        $isBooking ? 'Tickets' : 'Details' => $itemDetail,
        'Reference' => $reference,
        'M-Pesa receipt' => $payable->payment_reference,
        'Customer' => $payable->contact_name,
        'Phone' => $payable->contact_phone,
        'Email' => $payable->contact_email,
    ]])

    @include('mail.partials.button', ['url' => $adminUrl, 'label' => $isBooking ? 'View booking' : 'View order'])

    <p style="margin:0 0 8px; font-size:12px; line-height:1.6; color:#8a7a5e;">
        Reply to this email to contact {{ $payable->contact_name }} directly. You're receiving this because your address is on the Kivulini notification list.
    </p>
@endsection
