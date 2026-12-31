@php($days = $application->businessDaysWaiting())
@if ($days === null)
    <span class="text-muted">—</span>
@else
    <span @class(['font-medium whitespace-nowrap', 'text-danger' => $days > 3, 'text-warning' => $days === 3, 'text-body' => $days < 3])>
        {{ trans_choice(':count business day|:count business days', $days, ['count' => $days]) }}
    </span>
@endif
