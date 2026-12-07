@extends('mail.layouts.branded')

@section('title', 'Order confirmed')
@section('badge', 'Paid')
@section('preheader', "Payment received for your Kivulini order {$order->order_reference}.")

@section('content')
    <p style="margin:0 0 6px; font-size:12px; font-weight:bold; letter-spacing:2px; text-transform:uppercase; color:#c98a1b;">Thanks for your order</p>
    <h1 style="margin:0 0 14px; font-family:Georgia, 'Times New Roman', serif; font-size:26px; line-height:1.25; color:#0f2e25;">{{ $order->merchandise?->name ?? 'Kivulini merchandise' }}</h1>
    <p style="margin:0 0 22px; font-size:15px; line-height:1.6; color:#3d4a43;">
        Hi {{ \Illuminate\Support\Str::before(trim($order->contact_name), ' ') ?: $order->contact_name }}, we've received your M-Pesa payment. We'll be in touch on {{ $order->contact_phone }} to arrange delivery or pickup.
    </p>

    @include('mail.partials.rows', ['rows' => [
        'Order ref' => $order->order_reference,
        'Item' => $order->merchandise?->name,
        'Size / colour' => collect([$order->size, $order->color])->filter()->implode(' / '),
        'Quantity' => (string) $order->quantity,
        'Amount paid' => 'KES '.number_format((float) $order->total_price),
        'M-Pesa receipt' => $order->payment_reference,
    ]])

    <p style="margin:0 0 8px; font-size:13px; line-height:1.6; color:#6f6450;">
        Wear the adventure. Reply to this email if anything about your order needs changing.
    </p>
@endsection
