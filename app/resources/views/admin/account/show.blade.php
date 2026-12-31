@extends('admin.layout.master')
@section('title', $title)
@section('content')
    @php
        $card = 'rounded-sm border border-line bg-card p-5';
        $secondary = 'inline-flex w-full cursor-pointer items-center justify-center rounded-sm border border-line bg-chip px-4 py-2.5 text-sm font-semibold text-heading hover:bg-chip-hover';
        $currency = $account->currency->value;
        $money = fn (string $amount): string => $currency.' '.number_format((float) $amount, 2);
    @endphp

    <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <x-breadcrumb :items="[
            __('Dashboard') => route('admin.dashboard'),
            __('Accounts') => route('admin.account.index'),
            $account->account_number => null,
        ]" />
        <x-back-button :back-route="route('admin.account.index')" />
    </div>

    <div class="{{ $card }} mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-heading">{{ $account->user?->name }}</h2>
            <p class="mt-1 text-sm text-muted">
                {{ $account->type->label() }} · <span class="font-mono">{{ $account->account_number }}</span> · {{ __('Payment reference') }} <span class="font-mono">{{ $account->payment_reference }}</span> · {{ $account->user?->email }}
            </p>
        </div>
        <x-status :status="$account->status" />
    </div>

    <dl class="mb-6 grid gap-4 sm:grid-cols-3">
        @foreach ([__('Balance') => $balances['balance'], __('On hold') => $balances['held'], __('Available') => $balances['available']] as $label => $amount)
            <div class="{{ $card }}">
                <dt class="text-xs text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-xl font-semibold text-heading">{{ $money((string) $amount) }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($requests->isNotEmpty())
    <section class="{{ $card }} mb-6">
        <h3 class="text-sm font-semibold text-heading">{{ __('Waiting for approval') }}</h3>
        <ul class="mt-1 divide-y divide-line">
            @foreach ($requests as $request)
                @include('admin.account.partials.request')
            @endforeach
        </ul>
    </section>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <section class="{{ $card }}">
            <h3 class="text-sm font-semibold text-heading">{{ __('Statement') }}</h3>
            <ol class="mt-3 divide-y divide-line text-sm">
                @forelse ($lines as $line)
                    @php($entry = $line->entry)
                    <li class="py-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-medium text-heading">{{ $entry->description }}</p>
                                <p class="text-xs text-muted">{{ $entry->created_at?->forViewer()?->format('d M Y H:i') }} · <span class="font-mono">{{ $entry->reference }}</span> · {{ $entry->poster?->name }}{{ $entry->approver ? ' · '.__('approved by :name', ['name' => $entry->approver->name]) : '' }}{{ $entry->external_reference ? ' · '.$entry->external_reference : '' }}</p>
                                @if ($entry->reason)
                                    <p class="mt-1 whitespace-pre-line text-body">{{ $entry->reason }}</p>
                                @endif
                                @if ($entry->reversal)
                                    <p class="mt-1 text-xs text-warning">{{ __('Reversed by :reference', ['reference' => $entry->reversal->reference]) }}</p>
                                @endif
                            </div>
                            <p @class(['font-mono font-semibold', 'text-success' => $line->direction->value === 'credit', 'text-danger' => $line->direction->value === 'debit'])>
                                {{ $line->direction->value === 'credit' ? '+' : '−' }} {{ $money((string) $line->amount) }}
                            </p>
                        </div>
                        @can('ledger.reverse')
                            @if (! $entry->reversal && $entry->type === \App\Enums\JournalTypeEnum::Adjustment && ! $requests->contains('journal_entry_id', $entry->id))
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-xs font-semibold text-accent">{{ __('Reverse') }}</summary>
                                    <form action="{{ route('admin.ledger.reverse', [$account->id, $entry->id]) }}" method="POST" class="axios_form mt-2 max-w-md">
                                        @csrf
                                        <x-form.textarea name="reason" :text-area-id="'reverse-'.$entry->id" :label="__('Reason for the reversal')" req />
                                        <x-submit-button :label="__('Request reversal')" />
                                    </form>
                                </details>
                            @endif
                        @endcan
                    </li>
                @empty
                    <li class="py-6 text-center text-muted">{{ __('No entries yet.') }}</li>
                @endforelse
            </ol>
            <div class="mt-3">{{ $lines->links() }}</div>
        </section>

        <aside class="space-y-6">
            @can('ledger.adjust')
                <section class="{{ $card }}">
                    <h3 class="text-sm font-semibold text-heading">{{ __('Adjustment') }}</h3>
                    <p class="mt-0.5 text-xs text-muted">{{ __('A manual correction. Another person must approve it before it changes the balance.') }}</p>
                    <form action="{{ route('admin.ledger.adjust', $account->id) }}" method="POST" class="axios_form mt-3">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <x-form.select name="direction" :label="__('Effect on the balance')" :options="['credit' => __('Add money (credit)'), 'debit' => __('Take money (debit)')]" :placeholder="__('Choose')" req col="col-span-12" />
                        <x-form.input name="amount" :label="__('Amount').' ('.$currency.')'" inputmode="decimal" placeholder="0.00" req col="col-span-12 mb-4" />
                        <x-form.input name="external_reference" :label="__('Reference (optional)')" col="col-span-12 mb-4" />
                        <x-form.textarea name="reason" text-area-id="adjust-reason" :label="__('Reason')" req />
                        <x-submit-button :label="__('Request adjustment')" class="w-full" />
                    </form>
                </section>
            @endcan

            <section class="{{ $card }}">
                <h3 class="text-sm font-semibold text-heading">{{ __('Holds') }}</h3>
                @foreach ($account->holds->sortByDesc('id') as $hold)
                    <div class="mt-3 border-t border-line pt-3 text-sm">
                        <p @class(['font-mono font-semibold', 'text-heading' => ! $hold->released_at, 'text-muted line-through' => $hold->released_at])>{{ $money((string) $hold->amount) }}</p>
                        <p class="text-body">{{ $hold->reason }}</p>
                        <p class="text-xs text-muted">{{ $hold->placedBy?->name }} · {{ $hold->created_at?->forViewer()?->format('d M Y H:i') }}</p>
                        @if ($hold->released_at)
                            <p class="text-xs text-muted">{{ __('Released by :name on :date: :reason', ['name' => $hold->releasedBy?->name, 'date' => $hold->released_at->forViewer()->format('d M Y'), 'reason' => $hold->release_reason]) }}</p>
                        @else
                            @can('account-hold.release')
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-xs font-semibold text-accent">{{ __('Release') }}</summary>
                                    <form action="{{ route('admin.account-hold.release', $hold->id) }}" method="POST" class="axios_form mt-2">
                                        @csrf
                                        <x-form.textarea name="reason" :text-area-id="'release-'.$hold->id" :label="__('Reason for the release')" req />
                                        <x-submit-button :label="__('Release hold')" />
                                    </form>
                                </details>
                            @endcan
                        @endif
                    </div>
                @endforeach
                @can('account-hold.hold')
                    <details class="mt-3">
                        <summary class="{{ $secondary }}">{{ __('Place a hold') }}</summary>
                        <form action="{{ route('admin.account-hold.hold', $account->id) }}" method="POST" class="axios_form mt-3">
                            @csrf
                            <x-form.input name="amount" input-id="hold-amount" :label="__('Amount').' ('.$currency.')'" inputmode="decimal" placeholder="0.00" req col="col-span-12 mb-4" />
                            <x-form.textarea name="reason" text-area-id="hold-reason" :label="__('Reason')" req />
                            <x-submit-button :label="__('Place hold')" class="w-full" />
                        </form>
                    </details>
                @endcan
            </section>
        </aside>
    </div>
@endsection
