{{-- Label / value rows of one section. --}}
<table class="rows">
    @foreach ($rows as [$label, $value])
        <tr><td class="label">{{ $label }}</td><td class="value">{{ $value }}</td></tr>
    @endforeach
</table>
