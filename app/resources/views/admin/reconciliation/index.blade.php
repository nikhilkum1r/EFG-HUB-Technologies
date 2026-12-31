@extends('admin.layout.master')
@section('title', $title)
@section('content')
    @php
        $card = 'rounded-sm border border-line bg-card p-5';
    @endphp

    <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <x-breadcrumb :items="[
            __('Dashboard') => route('admin.dashboard'),
            __('Reconciliation') => null,
        ]" />
        @can('reconciliation.view')
            <a href="{{ route('admin.reconciliation.export.show') }}" class="rounded-sm border border-line bg-chip px-4 py-2 text-sm font-semibold text-heading hover:bg-chip-hover">{{ __('Export CSV') }}</a>
        @endcan
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
            <section class="{{ $card }}">
                <h2 class="text-sm font-semibold text-heading">{{ __('Reconciliations') }}</h2>
                <ol class="mt-3 divide-y divide-line text-sm">
                    @forelse ($reconciliations as $row)
                        @php($balanced = (float) $row->difference === 0.0)
                        <li class="py-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="font-medium text-heading">{{ $row->statement_date->format('d M Y') }} · {{ $row->currency->value }}</p>
                                <p @class(['font-semibold', 'text-success' => $balanced, 'text-danger' => ! $balanced])>
                                    {{ $balanced ? __('Balanced') : __('Difference :amount', ['amount' => number_format((float) $row->difference, 2)]) }}
                                </p>
                            </div>
                            <dl class="mt-2 grid gap-2 text-xs sm:grid-cols-5">
                                @foreach ([__('Bank statement') => $row->statement_balance, __('Ledger bank') => $row->ledger_bank_balance, __('Not posted') => $row->unposted, __('Owed to customers') => $row->customer_liabilities, __('Adjustments') => $row->adjustments] as $label => $amount)
                                    <div>
                                        <dt class="text-muted">{{ $label }}</dt>
                                        <dd class="font-mono text-heading">{{ number_format((float) $amount, 2) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                            @if ($row->note)
                                <p class="mt-2 whitespace-pre-line text-body">{{ $row->note }}</p>
                            @endif
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-3 text-xs text-muted">
                                <p>{{ __('Prepared by :name', ['name' => $row->preparer?->name]) }}{{ $row->approver ? ' · '.__('approved by :name', ['name' => $row->approver->name]) : '' }}</p>
                                @if (! $row->approved_at && $row->prepared_by !== auth('admin')->id() && auth('admin')->user()->can('reconciliation.approve'))
                                    <form action="{{ route('admin.reconciliation.approve', $row->id) }}" method="POST" class="axios_form">
                                        @csrf
                                        <x-submit-button :label="__('Approve')" />
                                    </form>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-muted">{{ __('No reconciliation yet.') }}</li>
                    @endforelse
                </ol>
                <div class="mt-3">{{ $reconciliations->links() }}</div>
            </section>

            @if ($openItems->isNotEmpty())
                <section class="{{ $card }}">
                    <h2 class="text-sm font-semibold text-heading">{{ __('Recorded but not posted') }}</h2>
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @foreach ($openItems as $item)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-2">
                                <span class="text-body">
                                    <a href="{{ route('admin.deposit.show', $item->id) }}" class="font-mono text-accent hover:underline">{{ $item->bank_reference }}</a>
                                    · {{ $item->value_date->format('d M Y') }} · {{ $item->payer_name }}
                                </span>
                                <span class="flex items-center gap-3">
                                    <x-status :status="$item->status" />
                                    <span class="font-mono font-semibold text-heading">{{ $item->currency->value }} {{ number_format((float) $item->amount, 2) }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        @can('reconciliation.create')
            <aside class="{{ $card }}">
                <h2 class="text-sm font-semibold text-heading">{{ __('New reconciliation') }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ __('Record the day\'s transactions first. The ledger is compared as it is now.') }}</p>
                <form action="{{ route('admin.reconciliation.store') }}" method="POST" class="axios_form mt-4 grid grid-cols-12 gap-y-4">
                    @csrf
                    <x-form.date-picker name="statement_date" :label="__('Statement date')" :value="now()->forViewer()->toDateString()" :max="now()->forViewer()->toDateString()" req col="col-span-12" />
                    <x-form.select name="currency" :label="__('Currency')" :options="\App\Enums\CurrencyEnum::options()" :placeholder="__('Choose')" req col="col-span-12" />
                    <x-form.input name="statement_balance" :label="__('Balance on the bank statement')" inputmode="decimal" placeholder="0.00" req col="col-span-12" />
                    <x-form.textarea name="note" text-area-id="reconciliation-note" :label="__('Explanation of any difference')" />
                    <div class="col-span-12"><x-submit-button :label="__('Compare and save')" class="w-full" /></div>
                </form>
            </aside>
        @endcan
    </div>
@endsection
