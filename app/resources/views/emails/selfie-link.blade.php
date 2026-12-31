@extends('emails.layout')

@section('title', 'Take your selfie on your phone')

@section('body')
    <p style="margin:0 0 14px; font-weight:700;">Dear {{ $customerName }},</p>
    <p style="margin:0 0 14px; font-size:16px; font-weight:700; color:#0f766e;">Your selfie link is ready.</p>
    <p style="margin:0 0 14px;">Open the link on your phone to take the selfie for your application with the phone's camera. Then go back to your computer to continue.</p>

    <p style="margin:22px 0;">
        <a href="{{ $url }}" style="display:inline-block; background-color:#0f766e; color:#ffffff; font-size:15px; font-weight:700; text-decoration:none; padding:13px 28px;">Take my selfie</a>
    </p>

    <x-mail.details title="Your Link Details" :rows="[
        'Purpose' => 'Selfie for your application',
        'Works' => 'Once only',
        'Valid for' => $expiresInMinutes.' minutes',
        'Requested on' => now()->format('j F Y \a\t H:i (T)'),
    ]" />

    <x-mail.heading>What Happens Next?</x-mail.heading>
    <p style="margin:0 0 14px;">If the button does not work, copy this address into your phone's browser:</p>
    <p style="margin:0 0 14px; font-size:13px; word-break:break-all;"><a href="{{ $url }}" style="color:#0f766e;">{{ $url }}</a></p>

    <x-mail.callout title="Important">If you did not ask for this, you can ignore this email. Nobody can see your application with this link.</x-mail.callout>
    <x-mail.callout title="Our Commitment to You" tone="commitment">We are committed to keeping your details and your account safe and confidential.</x-mail.callout>
@endsection
