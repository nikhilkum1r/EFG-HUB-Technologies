<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Account statement {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</title>
    <style>
        @page { margin: 112px 42px 62px 42px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }

        .letterhead { position: fixed; top: -88px; left: 0; right: 0; height: 66px; border-bottom: 1px solid #374151; }
        .letterhead td { vertical-align: middle; }
        .brand-name { font-size: 15px; font-weight: bold; }
        .brand-line { font-size: 7.5px; color: #4b5563; text-align: right; line-height: 1.55; }

        .footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 28px; border-top: 1px solid #9ca3af; font-size: 7.5px; color: #4b5563; padding-top: 4px; }
        .footer .page:before { content: "Page " counter(page); }

        h1 { font-size: 15px; margin: 0 0 8px; }
        .facts { border: 1px solid #9ca3af; margin-bottom: 12px; }
        .facts td { padding: 5px 8px; border-right: 1px solid #d1d5db; }
        .facts .k { color: #4b5563; font-size: 7.5px; text-transform: uppercase; }
        .facts .v { font-weight: bold; }

        .entries th { border-bottom: 1px solid #111827; padding: 4px; font-size: 7.5px; text-transform: uppercase; }
        .entries td { border-bottom: 1px solid #e5e7eb; padding: 5px 4px; }
        .entries .amount { text-align: right; white-space: nowrap; }
        .entries .total td { font-weight: bold; border-bottom: 1px solid #111827; }
    </style>
</head>
<body>
    @php($letterhead = \App\Support\PdfLetterhead::data())
    <div class="letterhead">
        <table>
            <tr>
                @if ($letterhead['logo'])
                    <td style="width: 46px;"><img src="{{ $letterhead['logo'] }}" alt="" style="height: 38px; width: auto;"></td>
                @endif
                <td><span class="brand-name">{{ $letterhead['name'] }}</span></td>
                <td>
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
                <td>{{ $letterhead['name'] }} · Confidential · Dates are shown in {{ $zone }} time.</td>
                <td class="page" style="width: 60px; text-align: right;"></td>
            </tr>
        </table>
    </div>

    <h1>Account statement</h1>
    <table class="facts">
        <tr>
            <td><div class="k">Customer</div><div class="v">{{ $user->name }}</div>{{ $user->customer_number }}</td>
            <td><div class="k">Account</div><div class="v">{{ $account->account_number }}</div>{{ $account->type->label() }} · {{ $account->currency->value }}</td>
            <td><div class="k">Period</div><div class="v">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</div></td>
            <td><div class="k">Created</div><div class="v">{{ now($zone)->format('d M Y') }}</div></td>
        </tr>
    </table>

    <table class="entries">
        <thead>
            <tr>
                <th style="width: 62px;">Date</th>
                <th style="width: 104px;">Reference</th>
                <th>Description</th>
                <th class="amount">Money in</th>
                <th class="amount">Money out</th>
                <th class="amount">Balance</th>
            </tr>
        </thead>
        <tbody>
            <tr class="total">
                <td colspan="5">Opening balance</td>
                <td class="amount">{{ $opening }}</td>
            </tr>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['reference'] }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td class="amount">{{ $row['in'] }}</td>
                    <td class="amount">{{ $row['out'] }}</td>
                    <td class="amount">{{ $row['balance'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No entries in this period.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="5">Closing balance</td>
                <td class="amount">{{ $closing }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
