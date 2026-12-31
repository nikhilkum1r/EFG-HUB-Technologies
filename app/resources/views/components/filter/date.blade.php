{{-- A date filter of a table: the DataTable reads it, as yyyy-mm-dd, via request('<id>'). --}}
@props([
    'id',
    'label' => '',
    'col' => 'w-full sm:w-1/2 md:w-1/6',
])

<div class="{{ $col }}">
    <div class="mb-3">
        @if ($label)
            <label for="{{ $id }}" class="mb-2 block text-[10px] font-bold uppercase tracking-wider text-muted">{{ $label }}</label>
        @endif
        <input type="date" id="{{ $id }}" data-date-picker class="filterable w-full rounded-sm border border-line-strong bg-field px-3 py-2.5 text-sm text-heading focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/25">
    </div>
</div>
