@extends('emails.layout')

@section('title', 'Your Application')

@section('body')
    <p style="margin:0 0 14px; font-weight:700;">Dear {{ $customerName }},</p>

    @if ($status === \App\Enums\ApplicationStatusEnum::Approved)
        <p style="margin:0 0 14px; font-size:16px; font-weight:700; color:#0f766e;">Your application is approved and your account is open.</p>
        <x-mail.details title="Your Account" :rows="['Application reference' => $reference, 'Account number' => $accountNumber]" />
        <p style="margin:0 0 14px;">Log in to {{ $siteName }} to see your account details and the payment reference for deposits.</p>
    @elseif ($status === \App\Enums\ApplicationStatusEnum::Declined)
        <p style="margin:0 0 14px;">Thank you for your application {{ $reference }}.</p>
        <p style="margin:0 0 14px;">After reviewing it, we are sorry to tell you that we cannot open an account for you.</p>
        <p style="margin:0 0 14px;">If you have a question, please use the contact form on our website and quote your reference.</p>
    @else
        <p style="margin:0 0 14px;">We need more information before we can finish reviewing your application {{ $reference }}.</p>
        <x-mail.callout title="What we need">{!! nl2br(e($requestMessage)) !!}</x-mail.callout>
        <p style="margin:0 0 14px;">Log in to {{ $siteName }}, open your account page and choose “Update your application”. Please do not send documents by email.</p>
    @endif
@endsection
