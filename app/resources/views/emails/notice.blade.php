@extends('emails.layout')

@section('title', $title)

@section('body')
    <p style="margin:0 0 14px; font-weight:700;">Dear {{ $customerName }},</p>
    <p style="margin:0 0 14px;">{{ $body }}</p>
    <p style="margin:0 0 14px;">Log in to {{ $siteName }} to see more. If this was not you, contact us at once.</p>
@endsection
