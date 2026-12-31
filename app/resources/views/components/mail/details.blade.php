@props(['title', 'rows'])
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:20px 0; border-collapse:collapse; font-size:14px;">
    <tr>
        <td colspan="2" style="padding:12px 14px; background-color:#0b2545; color:#ffffff; font-weight:700;">{{ $title }}</td>
    </tr>
    @foreach ($rows as $label => $value)
        <tr style="background-color:{{ $loop->odd ? '#f1f4f8' : '#ffffff' }};">
            <td width="38%" style="padding:11px 14px; color:#4b5563; vertical-align:top;">{{ $label }}</td>
            <td style="padding:11px 14px; color:#1f2933;">{{ $value }}</td>
        </tr>
    @endforeach
</table>
