@extends('emails.layout')

@section('title', 'Your Deposit')

@section('body')
    <p style="margin:0 0 14px; font-weight:700;">Dear {{ $customerName }},</p>
    <p style="margin:0 0 14px;">{{ $reversed ? 'A deposit that was credited to your account has been reversed.' : 'Your deposit was verified against our bank statement and credited to your account.' }}</p>
    <x-mail.details title="Deposit" :rows="['Amount' => $amount, 'Bank transaction' => $bankReference]" />
    <p style="margin:0 0 14px;">Log in to {{ $siteName }} to see your account. If you have a question, use the contact form on our website.</p>
@endsection
