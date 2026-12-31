@extends('admin.layout.master')
@section('title', $title)
@section('content')
    <div class="flex flex-1 flex-col">
        <div class="mb-4">
            <x-breadcrumb :items="[
                __('Dashboard') => route('admin.dashboard'),
                __('Accounts') => null,
            ]" />
        </div>

        @if ($requests->isNotEmpty())
            @php($card = 'rounded-sm border border-line bg-card p-5')
        <section class="{{ $card }} mb-6">
            <h3 class="text-sm font-semibold text-heading">{{ __('Waiting for approval') }}</h3>
            <ul class="mt-1 divide-y divide-line">
                @foreach ($requests as $request)
                    @include('admin.account.partials.request')
                @endforeach
            </ul>
        </section>
        @endif

        <div class="overflow-hidden rounded-sm border border-line bg-card">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-heading">{{ __('Customer accounts') }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ __('Balances are added up from the ledger.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <div class="dt-dark">
                    {{ $dataTable->table(['id' => 'account-table', 'class' => 'w-full text-sm']) }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    {{ $dataTable->scripts() }}
@endpush
