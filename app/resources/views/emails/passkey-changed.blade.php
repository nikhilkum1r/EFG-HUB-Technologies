@extends('emails.layout')

@section('title', 'Security Notice')

@section('body')
    <p style="margin:0 0 14px; font-weight:700;">Dear {{ $customerName }},</p>
    <p style="margin:0 0 14px;">The passkey “{{ $passkeyName }}” was {{ $added ? 'added to' : 'removed from' }} your {{ $siteName }} login on {{ now()->format('j F Y \a\t H:i (T)') }}.</p>
    <x-mail.callout title="Was this not you?">Log in, change your password, remove any passkey you do not recognise, and contact us through the form on our website.</x-mail.callout>
@endsection
