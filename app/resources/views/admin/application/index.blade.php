@extends('admin.layout.master')
@section('title', $title)
@section('content')
    <div class="flex flex-1 flex-col">
        <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <x-breadcrumb :items="[
                __('Dashboard') => route('admin.dashboard'),
                __('Applications') => null,
            ]" />
            @include('admin.cms.partials.filter-toggle')
        </div>

        <x-filter-panel>
            <x-filter.select id="status" :label="__('Status')" :options="\Illuminate\Support\Arr::except(\App\Enums\ApplicationStatusEnum::options(), ['draft'])" />
            <x-filter.select id="type" :label="__('Type')" :options="\App\Enums\AccountTypeEnum::options()" />
            <x-filter.select id="reviewer" :label="__('Reviewer')" :options="['none' => __('Not assigned')] + $reviewers" />
            <x-filter.date id="submitted_from" :label="__('Submitted from')" />
            <x-filter.date id="submitted_to" :label="__('Submitted to')" />
        </x-filter-panel>

        <div class="overflow-hidden rounded-sm border border-line bg-card">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-heading">{{ __('Account applications') }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ __('Submitted applications. Target: a decision within 2–3 business days.') }}</p>
            </div>
            <div class="p-4 sm:p-5">
                <div class="dt-dark">
                    {{ $dataTable->table(['id' => 'application-table', 'class' => 'w-full text-sm']) }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    {{ $dataTable->scripts() }}
@endpush
