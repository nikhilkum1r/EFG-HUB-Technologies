<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $agreementTitle }} — {{ $application->reference }}</title>
    <style>
        @page { margin: 112px 52px 62px 52px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111827; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }

        .letterhead { position: fixed; top: -88px; left: 0; right: 0; height: 66px; border-bottom: 1px solid #374151; }
        .letterhead td { border: 0; padding: 0; vertical-align: middle; }
        .brand-name { font-size: 15px; font-weight: bold; color: #111827; }
        .brand-line { font-size: 7.5px; color: #4b5563; text-align: right; line-height: 1.55; }
        .doc-tag { font-size: 7.5px; color: #111827; letter-spacing: 1px; text-transform: uppercase; text-align: right; font-weight: bold; }

        .footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 28px; border-top: 1px solid #9ca3af; font-size: 7.5px; color: #4b5563; }
        .footer td { border: 0; padding: 4px 0 0; }
        .footer .page { text-align: right; }
        .footer .page:before { content: "Page " counter(page); }

        h1 { font-size: 15px; font-weight: bold; margin: 2px 0 8px; color: #111827; }
        h3 { font-size: 9.5px; margin: 10px 0 3px; color: #111827; }
        .muted { color: #4b5563; }

        .control { border: 1px solid #9ca3af; margin-bottom: 4px; }
        .control td { padding: 5px 8px; border-right: 1px solid #d1d5db; font-size: 9px; }
        .control td:last-child { border-right: 0; }
        .control .k { color: #4b5563; font-size: 7.5px; text-transform: uppercase; letter-spacing: .5px; }
        .control .v { color: #111827; font-weight: bold; }

        .section { margin-top: 14px; page-break-inside: avoid; }
        .section-title { font-size: 10.5px; margin: 0 0 2px; color: #111827; border-bottom: 1px solid #111827; padding-bottom: 3px; text-transform: uppercase; letter-spacing: .4px; }
        .num { margin-right: 8px; color: #4b5563; }

        table.rows td { padding: 3.5px 4px; border-bottom: 1px solid #e5e7eb; font-size: 9.5px; }
        table.rows td.label { width: 32%; color: #4b5563; }
        table.rows td.value { color: #111827; }

        .agreement { border: 1px solid #d1d5db; padding: 8px 10px; margin: 8px 0; }
        .signature { height: 64px; border-bottom: 1px solid #6b7280; margin-top: 6px; }
    </style>
</head>
<body>
    @php($letterhead = \App\Support\PdfLetterhead::data())
    <div class="letterhead">
        <table>
            <tr>
                <td style="width: 55%;">
                    <table>
                        <tr>
                            @if ($letterhead['logo'])
                                <td style="width: 46px;"><img src="{{ $letterhead['logo'] }}" alt="" style="height: 38px; width: auto;"></td>
                            @endif
                            <td><span class="brand-name">{{ $letterhead['name'] }}</span></td>
                        </tr>
                    </table>
                </td>
                <td>
                    <div class="doc-tag">{{ ucwords($application->type->label()) }} application</div>
                    @foreach ($letterhead['lines'] as $line)
                        <div class="brand-line">{{ $line }}</div>
                    @endforeach
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        <table>
            <tr>
                <td>{{ $letterhead['name'] }} · Application {{ $application->reference }} · Confidential: contains personal and financial information.</td>
                <td class="page" style="width: 90px;"></td>
            </tr>
        </table>
    </div>

    <h1>{{ ucwords($application->type->label()) }} Application</h1>
    <table class="control">
        <tr>
            <td><div class="k">Reference</div><div class="v">{{ $application->reference }}</div></td>
            <td><div class="k">Submitted</div><div class="v">{{ $signature->signed_at->utc()->format('j F Y') }}</div></td>
            <td><div class="k">Customer no.</div><div class="v">{{ $user->customer_number }}</div></td>
            <td><div class="k">Status</div><div class="v">{{ $application->status->label() }}</div></td>
        </tr>
    </table>

    @php($sections = \App\Support\ApplicationSummary::sections($application))
    @foreach ($sections as $section)
        <div class="section">
        <h2 class="section-title"><span class="num">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $section['title'] }}</h2>
        @if ($section['rows'])
            @include('pdf.partials.rows', ['rows' => $section['rows']])
        @endif
        @foreach ($section['groups'] as $group)
            <h3>{{ $group['title'] }}</h3>
            @include('pdf.partials.rows', ['rows' => $group['rows']])
        @endforeach
        </div>
    @endforeach

    <div class="section">
    <h2 class="section-title"><span class="num">{{ str_pad((string) (count($sections) + 1), 2, '0', STR_PAD_LEFT) }}</span>Application Review</h2>
    @include('pdf.partials.rows', ['rows' => [
        ['Reference number', $application->reference],
        ['Status', $application->status->label()],
        ['Submitted', $signature->signed_at->utc()->format('Y-m-d H:i').' UTC'],
        ['What happens next', \App\Repositories\GeneralSettingRepository::agreement()['next_steps_text']],
    ]])
    </div>

    <h2 class="section-title" style="margin-top: 16px;"><span class="num">{{ str_pad((string) (count($sections) + 2), 2, '0', STR_PAD_LEFT) }}</span>Electronic Signature and Submission</h2>
    <p class="muted">{{ $agreementTitle }}</p>

    @php($pdfAgreementText = \App\Repositories\GeneralSettingRepository::agreement()['pdf_agreement_text'])
    <div class="agreement">
        @if ($pdfAgreementText)
            @if (strip_tags($pdfAgreementText) === $pdfAgreementText)
                @foreach (preg_split('/\R{2,}/', trim($pdfAgreementText)) as $paragraph)
                    <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                @endforeach
            @else
                {!! \App\Support\SafeHtml::clean($pdfAgreementText) !!}
            @endif
        @else
            {!! \App\Support\SafeHtml::clean($signature->agreement_text) !!}
        @endif
    </div>

    <h3>Consent</h3>
    <p>{{ $signature->consent_text }}</p>

    <h3>Signature</h3>
    <img class="signature" src="{{ $signatureImage }}" alt="Signature">
    <p>{{ $signature->signer_name }}@if ($company = $application->section('company')), on behalf of {{ $company['company_name'] ?? '' }}@endif</p>

    <h3>Signature record</h3>
    @php($record = array_values(array_filter([
        ['Customer number', $user->customer_number],
        ['Customer email', $user->email],
        ['Application reference', $application->reference],
        ($company = $application->section('company')) ? ['Company', $company['company_name'] ?? ''] : null,
        $company ? ['Registration number', $company['registration_number'] ?? ''] : null,
        ['Agreement version', $signature->agreement_version],
        ['Signed at (UTC)', $signature->signed_at->utc()->format('Y-m-d H:i:s')],
        ['IP address', $signature->ip_address],
        ['Agreement SHA-256', $signature->agreement_hash],
        ['Device', $signature->user_agent],
    ])))
    @include('pdf.partials.rows', ['rows' => $record])
</body>
</html>
