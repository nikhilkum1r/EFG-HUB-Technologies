@extends('emails.layout')

@section('title', 'Enquiry Received')

@section('body')
    <p style="margin:0 0 14px; font-weight:700;">Dear {{ $senderName }},</p>
    <p style="margin:0 0 14px; font-size:16px; font-weight:700; color:#0f766e;">Thank you for getting in touch.</p>
    <p style="margin:0 0 14px;">We have received your enquiry sent through the {{ $siteName }} website. A member of our team will review it and reply to you by email.</p>
    <p style="margin:0 0 14px;">Please do not send passwords, card numbers, one-time codes or identity documents by email.</p>
    <p style="margin:0 0 14px;">If you did not send this enquiry, you can ignore this email.</p>
@endsection
