@extends('emails.layout')

@section('title', 'Application Acknowledgement')

@section('tagline', 'Automated Application Acknowledgement')

@section('body')
    <p style="margin:0 0 14px; font-weight:700;">Dear {{ $customerName }},</p>
    <p style="margin:0 0 14px;">Thank you for choosing {{ \App\Repositories\BrandingSettingRepository::config()['site_name'] }}.</p>
    <p style="margin:0 0 14px;">We hereby acknowledge receipt of your online banking account application and the accompanying Know Your Customer (KYC) documentation submitted through our online application platform. Our system has successfully received your application package, including the personal information and supporting documents provided for the onboarding process.</p>

    <x-mail.details title="Your Application Details" :rows="[
        'Reference' => $reference,
        'Account type' => $accountType,
        'Submission date' => now()->format('j F Y \a\t H:i (T)'),
        'Status' => 'Received — under review',
    ]" />

    <x-mail.heading>Application Documentation Received</x-mail.heading>
    <p style="margin:0 0 10px;">The following was received with your application:</p>
    <ul style="margin:0 0 14px; padding-left:20px;">
        <li style="margin-bottom:6px;">Completed online banking application form</li>
        <li style="margin-bottom:6px;">Personal information and client identification details</li>
        @foreach ($documentLabels as $label)
            <li style="margin-bottom:6px;">{{ $label }}</li>
        @endforeach
        <li style="margin-bottom:6px;">KYC declaration and compliance information</li>
    </ul>

    <x-mail.heading>What Happens Next?</x-mail.heading>
    <p style="margin:0 0 14px;">Your application has now been forwarded for preliminary assessment by the relevant client onboarding and compliance team. {{ \App\Repositories\GeneralSettingRepository::agreement()['email_next_steps_text'] }}</p>
    <p style="margin:0 0 10px;">The verification process may include:</p>
    <ol style="margin:0 0 14px; padding-left:20px;">
        <li style="margin-bottom:6px;">Review and authentication of submitted identification documents.</li>
        <li style="margin-bottom:6px;">Verification of personal information and residential details.</li>
        <li style="margin-bottom:6px;">KYC and Anti-Money Laundering (AML) compliance screening.</li>
        <li style="margin-bottom:6px;">Assessment of the submitted application in accordance with applicable regulations.</li>
    </ol>
    <p style="margin:0 0 14px;">Should any additional information or documentation be required, the relevant team will contact you through your registered email address.</p>
    <p style="margin:0 0 14px;">You can also log in at any time to see the status of your application and download your signed agreement.</p>
    <p style="margin:0 0 14px;">Please do not send passports, identity documents or bank statements by email. We will tell you how to share documents securely if they are needed.</p>

    <x-mail.callout title="Important">Receipt of your application does not constitute final approval or confirmation that an account has been opened. You will receive a separate notification once the review has been completed and the outcome has been determined.</x-mail.callout>
    <x-mail.callout title="Our Commitment to You" tone="commitment">We are committed to providing professional, reliable and confidential service.</x-mail.callout>

    <p style="margin:0 0 14px;">Thank you for your interest in {{ \App\Repositories\BrandingSettingRepository::config()['site_name'] }} and for your cooperation throughout the application process.</p>
@endsection
