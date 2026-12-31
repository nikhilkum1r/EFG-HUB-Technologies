@extends('emails.layout')

@section('title', 'Security Verification')

@section('notice', 'This is an automated security notification. Please do not reply.')

@section('body')
    <p style="margin:0 0 14px; font-weight:700;">Dear Customer,</p>
    <p style="margin:0 0 14px;">{{ $intro }}</p>

    <div style="margin:22px 0; padding:20px; background-color:#f1f4f8; border:1px solid #dbe2ea; text-align:center;">
        <span style="font-size:34px; font-weight:700; letter-spacing:10px; color:#0b2545;">{{ $code }}</span>
    </div>

    <p style="margin:0 0 14px;">This code is valid for <strong>{{ $expiresInMinutes }} minutes only</strong>.</p>
    <p style="margin:0 0 14px; font-weight:700; color:#0f766e;">Do not share this code with anyone.</p>
    <p style="margin:0 0 14px;">If you did not initiate this request, please contact {{ $siteName }} through its official customer service channels.</p>
    <p style="margin:0 0 14px;">Thank you for choosing {{ $siteName }}.</p>
@endsection
