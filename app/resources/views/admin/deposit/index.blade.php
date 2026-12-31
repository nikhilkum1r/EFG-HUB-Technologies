@extends('admin.layout.master')
@section('title', $title)
@section('content')
    @php
        $card = 'rounded-sm border border-line bg-card p-5';
        $summary = 'flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 [&::-webkit-details-marker]:hidden';
    @endphp

    <div class="flex flex-1 flex-col">
        <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <x-breadcrumb :items="[
                __('Dashboard') => route('admin.dashboard'),
                __('Deposits') => null,
            ]" />
            @include('admin.cms.partials.filter-toggle')
        </div>

        <x-filter-panel>
            <x-filter.select id="status" :label="__('Status')" :options="\Illuminate\Support\Arr::except(\App\Enums\DepositStatusEnum::options(), ['pending_bank_confirmation'])" />
        </x-filter-panel>

        @can('bank-transaction.create')
            <details class="{{ $card }} mb-4">
                <summary class="{{ $summary }}">
                    <span>
                        <span class="block text-sm font-semibold text-heading">{{ __('Record a bank transaction') }}</span>
                        <span class="block text-xs text-muted">{{ __('Copy it from the bank statement. It is matched by the payment reference when possible.') }}</span>
                    </span>
                    <span class="rounded-sm bg-cta px-4 py-2 text-sm font-semibold text-on-accent hover:bg-cta-hover">+ {{ __('Record transaction') }}</span>
                </summary>
                <form action="{{ route('admin.bank-transaction.store') }}" method="POST" class="axios_form mt-4 grid grid-cols-12 gap-x-4 gap-y-3 border-t border-line pt-4">
                    @csrf
                    <x-form.input name="bank_reference" :label="__('Bank transaction ID')" req col="col-span-12" />
                    @include('admin.deposit.partials.fields', ['transaction' => null])
                    <div class="col-span-12"><x-submit-button :label="__('Record')" /></div>
                </form>
            </details>
        @endcan

        {{-- Where customers pay: one line, because it is set up once and rarely changed. --}}
        <details class="{{ $card }} mb-6 {{ $bank['bank_iban'] ? '' : 'border-warning' }}">
            <summary class="{{ $summary }} {{ auth('admin')->user()->can('deposit.update') ? '' : 'pointer-events-none' }}">
                <span>
                    <span class="block text-sm font-semibold text-heading">{{ __('Company bank details') }}</span>
                    @if ($bank['bank_iban'])
                        <span class="block text-xs text-muted">{{ $bank['bank_beneficiary'] }} · {{ $bank['bank_name'] }} · <span class="font-mono">{{ $bank['bank_iban'] }}</span></span>
                    @else
                        <span class="block text-xs text-warning">{{ __('Not set. Customers cannot see where to pay until you add them.') }}</span>
                    @endif
                </span>
                @can('deposit.update')
                    <span class="rounded-sm border border-line bg-chip px-4 py-2 text-sm font-semibold text-heading hover:bg-chip-hover">{{ $bank['bank_iban'] ? __('Edit') : __('Add bank details') }}</span>
                @endcan
            </summary>
            @can('deposit.update')
                <form action="{{ route('admin.deposit.bank-details.update') }}" method="POST" class="axios_form mt-4 grid grid-cols-12 gap-x-4 gap-y-3 border-t border-line pt-4">
                    @csrf
                    <p class="col-span-12 text-xs text-muted">{{ __('Customers with an account are told to pay here. Every change is recorded.') }}</p>
                    <x-form.input name="bank_beneficiary" :label="__('Beneficiary')" :value="$bank['bank_beneficiary']" req />
                    <x-form.input name="bank_name" :label="__('Bank')" :value="$bank['bank_name']" req />
                    <x-form.input name="bank_iban" :label="__('IBAN or account number')" :value="$bank['bank_iban']" req />
                    <x-form.input name="bank_bic" :label="__('BIC / SWIFT')" :value="$bank['bank_bic']" />
                    <div class="col-span-12"><x-submit-button :label="__('Save bank details')" /></div>
                </form>
            @endcan
        </details>

        @if ($declarations->isNotEmpty())
            <section class="{{ $card }} mb-6">
                <h2 class="text-sm font-semibold text-heading">{{ __('Customers say they have paid') }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ __('Not money until it is on the bank statement. A receipt is not proof of payment.') }}</p>
                <ul class="mt-3 divide-y divide-line text-sm">
                    @foreach ($declarations as $declaration)
                        <li class="py-2">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="text-body">{{ $declaration->account->user?->name }} · <span class="font-mono">{{ $declaration->account->payment_reference }}</span> · {{ $declaration->paid_on->format('d M Y') }}</span>
                            <span class="flex items-center gap-4">
                                @if ($declaration->receipt_media_id)
                                    <a href="{{ route('admin.deposit.receipt.show', $declaration->id) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-accent hover:underline">{{ __('Receipt') }}</a>
                                @endif
                                <span class="font-mono font-semibold text-heading">{{ $declaration->account->currency->value }} {{ number_format((float) $declaration->amount, 2) }}</span>
                            </span>
                            </div>
                            @can('deposit.reject')
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-xs font-semibold text-accent">{{ __('Dismiss') }}</summary>
                                    <form action="{{ route('admin.deposit.declaration.reject', $declaration->id) }}" method="POST" class="axios_form mt-2 max-w-md">
                                        @csrf
                                        <x-form.textarea name="reason" :text-area-id="'dismiss-'.$declaration->id" :label="__('Why it is dismissed')" req />
                                        <x-submit-button :label="__('Dismiss note')" />
                                    </form>
                                </details>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="overflow-hidden rounded-sm border border-line bg-card">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-heading">{{ __('Bank transactions') }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ __('Money is credited only after a second person approves it.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <div class="dt-dark">
                    {{ $dataTable->table(['id' => 'deposit-table', 'class' => 'w-full text-sm']) }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    {{ $dataTable->scripts() }}
@endpush
