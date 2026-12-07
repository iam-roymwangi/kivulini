@extends('mail.layouts.branded')

@section('title', 'Test notification')
@section('badge', 'Test')
@section('preheader', 'Your Kivulini notification emails are set up correctly.')

@section('content')
    <h1 style="margin:0 0 14px; font-family:Georgia, 'Times New Roman', serif; font-size:24px; line-height:1.25; color:#0f2e25;">Notifications are working</h1>
    <p style="margin:0 0 22px; font-size:15px; line-height:1.6; color:#3d4a43;">
        This address will receive Kivulini Adventures notifications for new payments and contact form messages.
    </p>
@endsection
