{{-- One adjustment or reversal waiting for a second person. --}}
@php
    $reverses = $request->journalEntry;
    $line = $reverses?->lines->firstWhere('account_id', $request->account_id);
    $direction = $reverses ? $line?->direction->opposite() : $request->direction;
    $amount = $request->account->currency->value.' '.number_format((float) ($reverses ? $line?->amount : $request->amount), 2);
    $own = $request->requested_by === auth('admin')->id();
@endphp
<li class="py-3 text-sm">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-medium text-heading">{{ $reverses ? __('Reversal of :reference', ['reference' => $reverses->reference]) : __('Manual adjustment') }}</p>
            <p class="text-xs text-muted">
                <a href="{{ route('admin.account.show', $request->account_id) }}" class="text-accent hover:underline">{{ $request->account->user?->name }} · <span class="font-mono">{{ $request->account->account_number }}</span></a>
                · {{ __('requested by :name', ['name' => $request->requester?->name]) }} · {{ $request->created_at?->forViewer()?->format('d M Y H:i') }}
            </p>
            <p class="mt-1 whitespace-pre-line text-body">{{ $request->reason }}</p>
        </div>
        <p class="font-mono font-semibold text-heading">{{ $direction?->value === 'credit' ? '+' : '−' }} {{ $amount }}</p>
    </div>
    <div class="mt-2 flex flex-wrap items-start gap-3">
        @if ($own)
            <p class="text-xs text-warning">{{ __('Waiting for another person to approve it.') }}</p>
        @else
            @can('ledger.approve')
                <form action="{{ route('admin.ledger.approve', $request->id) }}" method="POST" class="axios_form">
                    @csrf
                    <x-submit-button :label="__('Approve and post')" />
                </form>
            @endcan
        @endif
        @can('ledger.reject')
            <details class="min-w-48">
                <summary class="cursor-pointer text-xs font-semibold text-accent">{{ $own ? __('Withdraw') : __('Reject') }}</summary>
                <form action="{{ route('admin.ledger.reject', $request->id) }}" method="POST" class="axios_form mt-2 max-w-md">
                    @csrf
                    <x-form.textarea name="reason" :text-area-id="'reject-request-'.$request->id" :label="__('Reason')" req />
                    <x-submit-button :label="$own ? __('Withdraw request') : __('Reject request')" />
                </form>
            </details>
        @endcan
    </div>
</li>
