@php
    $branding = \App\Repositories\BrandingSettingRepository::config();
    $general = \App\Repositories\GeneralSettingRepository::config();
    $siteName = $branding['site_name'];
    $logoPath = $branding['logo']?->src;
    $logoUrl = $logoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath) ? \Illuminate\Support\Facades\Storage::disk('public')->url($logoPath) : null;
    $address = $general['address'] ? preg_replace('/\s*\R\s*/', ', ', trim($general['address'])) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $siteName)</title>
</head>
{{-- Inline styles only: many mail apps drop <style> blocks. --}}
<body style="margin:0; padding:0; background-color:#eef0f3; font-family:Arial, Helvetica, sans-serif; color:#1f2933;">
    <div style="max-width:620px; margin:0 auto; padding:24px 12px;">
        <div style="background-color:#ffffff; border:1px solid #e3e5e8;">
            {{-- Header: logo and name --}}
            <div style="padding:22px 28px;">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="" height="40" style="height:40px; width:auto; vertical-align:middle; margin-right:12px; border:0;">
                @endif
                <span style="font-size:18px; font-weight:700; letter-spacing:.5px; color:#0b2545; vertical-align:middle;">{{ strtoupper($siteName) }}</span>
            </div>

            {{-- Title banner --}}
            <div style="background-color:#0b2545; padding:26px 28px; border-bottom:4px solid #0f766e;">
                <div style="font-size:26px; font-weight:700; line-height:1.25; color:#ffffff;">@yield('title')</div>
                <div style="margin-top:6px; font-size:17px; font-weight:700; color:#5eead4;">{{ $siteName }}</div>
            </div>

            {{-- Body --}}
            <div style="padding:26px 28px 8px; font-size:15px; line-height:1.6; color:#1f2933;">
                @yield('body')
            </div>

            {{-- Help and sign-off --}}
            <div style="padding:0 28px 26px; font-size:15px; line-height:1.6;">
                <x-mail.heading>For Assistance</x-mail.heading>
                <p style="margin:0 0 8px; font-weight:700; color:#0b2545;">{{ $siteName }}</p>
                @if ($address)
                    <p style="margin:0 0 8px; color:#1f2933;">{{ $address }}</p>
                @endif
                @if ($general['contact_email'])
                    <p style="margin:0; font-size:14px;">Email: <a href="mailto:{{ $general['contact_email'] }}" style="color:#0f766e;">{{ $general['contact_email'] }}</a></p>
                @endif
                <p style="margin:0; font-size:14px;">Website: <a href="{{ url('/') }}" style="color:#0f766e;">{{ url('/') }}</a></p>
                @if ($general['contact_phone'])
                    <p style="margin:0; font-size:14px;">Phone: {{ $general['contact_phone'] }}@if ($general['office_hours']) ({{ $general['office_hours'] }})@endif</p>
                @endif

                <p style="margin:18px 0 0;">We look forward to assisting you.</p>
                <p style="margin:14px 0 0; font-weight:700; color:#0b2545;">Kind regards,<br>{{ $siteName }}</p>
                @hasSection('tagline')
                    <p style="margin:6px 0 0; font-size:12px; font-style:italic; color:#6b7280;">@yield('tagline')</p>
                @endif
                <p style="margin:18px 0 0; font-size:12px; line-height:1.5; color:#6b7280;">
                    @hasSection('notice')
                        @yield('notice')
                    @else
                        This is an automatically generated email. Please keep it for future correspondence. We will never ask for your password or a one-time code by phone, email or chat.
                    @endif
                </p>
            </div>
        </div>
    </div>
</body>
</html>
