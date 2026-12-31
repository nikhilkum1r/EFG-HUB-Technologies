{{-- Status badge (social-cart-app x-status API), only the statuses this project uses, colours from the theme tokens. --}}
@props(['status'])

@php
    // Deposit statuses have wording fixed by the specification; the rest read from their value.
    $label = $status instanceof \App\Enums\DepositStatusEnum ? $status->label() : null;
    $status = $status instanceof \BackedEnum ? $status->value : (string) $status;

    $statusMap = [
        'active' => ['class' => 'bg-success/10 text-success', 'icon' => 'fa-check-circle'],
        'published' => ['class' => 'bg-success/10 text-success', 'icon' => 'fa-globe'],
        'handled' => ['class' => 'bg-success/10 text-success', 'icon' => 'fa-check-double'],
        'draft' => ['class' => 'bg-chip text-muted', 'icon' => 'fa-pen-to-square'],
        'inactive' => ['class' => 'bg-danger/10 text-danger', 'icon' => 'fa-times-circle'],
        'submitted' => ['class' => 'bg-info/10 text-info', 'icon' => 'fa-paper-plane'],
        'resubmitted' => ['class' => 'bg-info/10 text-info', 'icon' => 'fa-rotate'],
        'under_review' => ['class' => 'bg-info/10 text-info', 'icon' => 'fa-magnifying-glass'],
        'more_information_required' => ['class' => 'bg-warning/10 text-warning', 'icon' => 'fa-circle-question'],
        'on_hold' => ['class' => 'bg-warning/10 text-warning', 'icon' => 'fa-pause'],
        'approved' => ['class' => 'bg-success/10 text-success', 'icon' => 'fa-check-circle'],
        'declined' => ['class' => 'bg-danger/10 text-danger', 'icon' => 'fa-times-circle'],
        'pending' => ['class' => 'bg-chip text-muted', 'icon' => 'fa-clock'],
        'accepted' => ['class' => 'bg-success/10 text-success', 'icon' => 'fa-check-circle'],
        'rejected' => ['class' => 'bg-danger/10 text-danger', 'icon' => 'fa-times-circle'],
        'received_unmatched' => ['class' => 'bg-warning/10 text-warning', 'icon' => 'fa-circle-question'],
        'confirmed' => ['class' => 'bg-success/10 text-success', 'icon' => 'fa-check-circle'],
        'reversed' => ['class' => 'bg-danger/10 text-danger', 'icon' => 'fa-rotate-left'],
        'open' => ['class' => 'bg-warning/10 text-warning', 'icon' => 'fa-envelope'],
    ];

    $config = $statusMap[$status] ?? ['class' => 'bg-chip text-muted', 'icon' => 'fa-circle'];
@endphp

<span class="inline-flex items-center justify-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold leading-tight {{ $config['class'] }}">
    <i class="fa {{ $config['icon'] }} text-[10px]" aria-hidden="true"></i>
    <span>{{ $label ?? str($status)->headline() }}</span>
</span>
