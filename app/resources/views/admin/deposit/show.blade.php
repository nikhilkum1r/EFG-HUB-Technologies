@extends('admin.layout.master')
@section('title', $title)
@section('content')
    @php
        use App\Enums\DepositStatusEnum as Status;

        $status = $transaction->status;
        $card = 'rounded-sm border border-line bg-card p-5';
        $secondary = 'inline-flex w-full cursor-pointer items-center justify-center rounded-sm border border-line bg-chip px-4 py-2.5 text-sm font-semibold text-heading hover:bg-chip-hover';
        $open = in_array($status, [Status::ReceivedUnmatched, Status::UnderReview], true);
        $ownWork = in_array(auth('admin')->id(), [$transaction->recorded_by, $transaction->matched_by], true);
        $rows = array_filter([
            __('Bank transaction ID') => $transaction->bank_reference,
            __('Amount') => $transaction->currency->value.' '.number_format((float) $transaction->amount, 2),
            __('Value date') => $transaction->value_date->format('d M Y'),
            __('Payer') => $transaction->payer_name,
            __('Reference on the statement') => $transaction->reference_text,
            __('Recorded by') => $transaction->recorder?->name,
            __('Matched by') => $transaction->matcher?->name,
            __('Match') => $transaction->match_note,
            __('Approved by') => $transaction->approver ? $transaction->approver->name.' · '.$transaction->approved_at?->forViewer()?->format('d M Y H:i') : null,
            __('Journal') => $transaction->journalEntry?->reference,
            __('Reversal journal') => $transaction->journalEntry?->reversal?->reference,
            ($status === Status::Reversed ? __('Reason for reversal') : __('Reason for rejection')) => $transaction->reason,
        ]);
    @endphp

    <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <x-breadcrumb :items="[
            __('Dashboard') => route('admin.dashboard'),
            __('Deposits') => route('admin.deposit.index'),
            $transaction->bank_reference => null,
        ]" />
        <x-back-button :back-route="route('admin.deposit.index')" />
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
        <section class="{{ $card }}">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold text-heading">{{ $status === Status::Confirmed ? __('Bank-verified deposit') : __('Bank transaction') }}</h2>
                <x-status :status="$status" />
            </div>
            <dl class="mt-4 space-y-2 text-sm">
                @foreach ($rows as $label => $value)
                    <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-3">
                        <dt class="text-muted">{{ $label }}</dt>
                        <dd class="break-words font-medium text-heading">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        @if ($declarations->isNotEmpty())
            <section class="{{ $card }}">
                <h3 class="text-sm font-semibold text-heading">{{ __('What the customer reported') }}</h3>
                <p class="mt-0.5 text-xs text-muted">{{ __('"I have paid" notes on this account. A receipt is not proof of payment.') }}</p>
                <ul class="mt-2 divide-y divide-line text-sm">
                    @foreach ($declarations as $declaration)
                        @php($same = \Brick\Math\BigDecimal::of((string) $declaration->amount)->isEqualTo((string) $transaction->amount))
                        <li class="flex flex-wrap items-center justify-between gap-3 py-2">
                            <span class="text-body">
                                <span class="font-mono font-semibold text-heading">{{ $transaction->currency->value }} {{ number_format((float) $declaration->amount, 2) }}</span>
                                · {{ __('paid on :date', ['date' => $declaration->paid_on->format('d M Y')]) }}
                            </span>
                            <span class="flex items-center gap-4 text-xs font-semibold">
                                <span @class(['text-success' => $same, 'text-warning' => ! $same])>{{ $same ? __('Amount matches') : __('Amount differs') }}</span>
                                @if ($declaration->receipt_media_id)
                                    <a href="{{ route('admin.deposit.receipt.show', $declaration->id) }}" target="_blank" rel="noopener" class="text-accent hover:underline">{{ __('Receipt') }}</a>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="{{ $card }}">
            <h3 class="text-sm font-semibold text-heading">{{ __('History') }}</h3>
            <ol class="mt-3 space-y-3 border-l border-line pl-4 text-sm">
                @foreach ($history as $event)
                    <li>
                        <p class="font-medium text-heading">{{ __($event['label']) }}</p>
                        <p class="text-xs text-muted">{{ $event['who'] }} · {{ $event['at']?->forViewer()?->format('d M Y H:i') }}</p>
                        @if ($event['reason'])
                            <p class="mt-0.5 whitespace-pre-line text-body">{{ $event['reason'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        @if ($status === Status::Rejected && auth('admin')->user()->can('bank-transaction.update'))
            <details class="{{ $card }}">
                <summary class="cursor-pointer text-sm font-semibold text-accent">{{ __('Reopen and correct') }}</summary>
                <p class="mt-1 text-xs text-muted">{{ __('For a wrong rejection or a typing mistake. Another person must approve it afterwards.') }}</p>
                <form action="{{ route('admin.bank-transaction.correct', $transaction->id) }}" method="POST" class="axios_form mt-4 grid grid-cols-12 gap-x-4 gap-y-3">
                    @csrf
                    @include('admin.deposit.partials.fields')
                    <x-form.textarea name="reason" text-area-id="correct-reason" :label="__('Why it is reopened')" req />
                    <div class="col-span-12"><x-submit-button :label="__('Reopen')" /></div>
                </form>
            </details>
        @endif
        </div>

        <aside class="space-y-6">
            <section class="{{ $card }}">
                <h3 class="text-sm font-semibold text-heading">{{ __('Account') }}</h3>
                @if ($transaction->account)
                    <p class="mt-2 text-sm text-body">{{ $transaction->account->user?->name }}</p>
                    <p class="font-mono text-sm text-muted">{{ $transaction->account->account_number }} · {{ $transaction->account->payment_reference }}</p>
                    @can('account.view')
                        <a href="{{ route('admin.account.show', $transaction->account_id) }}" class="mt-1 inline-block text-xs font-semibold text-accent hover:underline">{{ __('Balance and statement') }}</a>
                    @endcan
                    @if ($nameDiffers)
                        <p class="mt-3 rounded-sm border border-warning bg-warning/10 px-3 py-2 text-xs text-warning" role="alert">
                            {{ __('The payer ":payer" is not the account holder\'s name. Check before you approve.', ['payer' => $transaction->payer_name]) }}
                        </p>
                    @endif
                @else
                    <p class="mt-2 text-sm text-muted">{{ __('Not matched.') }}</p>
                @endif

                @if ($open)
                    @can('bank-transaction.update')
                        <details class="mt-3" @if ($status === Status::ReceivedUnmatched) open @endif>
                            <summary class="{{ $secondary }}">{{ $transaction->account ? __('Match to another account') : __('Match to an account') }}</summary>
                            <form action="{{ route('admin.bank-transaction.match', $transaction->id) }}" method="POST" class="axios_form mt-3">
                                @csrf
                                <x-form.input name="account_key" :label="__('Account number or payment reference')" req col="col-span-12 mb-4" />
                                <x-form.textarea name="note" text-area-id="match-note" :label="__('Why this account')" req />
                                <x-submit-button :label="__('Match')" class="w-full" />
                            </form>
                        </details>
                    @endcan
                @endif
            </section>

            @if ($open || $status === Status::Confirmed)
                <section class="{{ $card }}">
                    <h3 class="text-sm font-semibold text-heading">{{ __('Decision') }}</h3>
                    @if ($status === Status::UnderReview)
                        @can('deposit.approve')
                            @if ($ownWork)
                                <p class="mt-2 text-sm text-muted">{{ __('Waiting for another person to approve it.') }}</p>
                            @else
                                @php($question = __('Credit :amount to account :number (:name)?', ['amount' => $transaction->currency->value.' '.number_format((float) $transaction->amount, 2), 'number' => $transaction->account?->account_number, 'name' => $transaction->account?->user?->name]))
                                <form action="{{ route('admin.deposit.approve', $transaction->id) }}" method="POST" class="axios_form mt-3"
                                    data-confirm="{{ $question }}{{ $nameDiffers ? ' '.__('The payer name is different.') : '' }}" data-confirm-button="{{ __('Yes, credit it') }}">
                                    @csrf
                                    <x-submit-button :label="__('Approve and credit the account')" class="w-full" />
                                </form>
                            @endif
                        @endcan
                    @endif
                    @if ($open && auth('admin')->user()->can('deposit.reject'))
                        <details class="mt-2">
                            <summary class="{{ $secondary }}">{{ __('Reject') }}</summary>
                            <form action="{{ route('admin.deposit.reject', $transaction->id) }}" method="POST" class="axios_form mt-3">
                                @csrf
                                <x-form.textarea name="reason" text-area-id="reject-reason" :label="__('Reason')" req />
                                <x-submit-button :label="__('Reject')" class="w-full" />
                            </form>
                        </details>
                    @endif
                    @if ($reversalRequest)
                        <ul class="mt-1">
                            @include('admin.account.partials.request', ['request' => $reversalRequest])
                        </ul>
                    @elseif ($status === Status::Confirmed && auth('admin')->user()->can('deposit.reverse'))
                        <details class="mt-3">
                            <summary class="{{ $secondary }}">{{ __('Reverse or return') }}</summary>
                            <form action="{{ route('admin.deposit.reverse', $transaction->id) }}" method="POST" class="axios_form mt-3">
                                @csrf
                                <x-form.textarea name="reason" text-area-id="reverse-reason" :label="__('Reason')" req />
                                <x-submit-button :label="__('Request reversal')" class="w-full" />
                            </form>
                        </details>
                    @endif
                </section>
            @endif
        </aside>
    </div>
@endsection
