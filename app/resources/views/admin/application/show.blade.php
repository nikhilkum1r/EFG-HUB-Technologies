@extends('admin.layout.master')
@section('title', $title)
@section('content')
    @php
        use App\Enums\ApplicationStatusEnum as Status;
        use App\Enums\DocumentStatusEnum;
        use App\Support\ApplicationForm;

        $status = $application->status;
        $underReview = $status === Status::UnderReview;
        $admin = auth('admin')->user();
        $card = 'rounded-md border border-line bg-card';
        $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3.5';
        $button = 'inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-sm px-4 py-2.5 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent/40';
        $secondary = $button.' border border-line bg-chip text-heading hover:bg-chip-hover';
        $small = 'inline-flex cursor-pointer items-center justify-center rounded-sm border border-line px-3 py-1.5 text-xs font-semibold hover:bg-chip';

        $initials = str($application->user?->name)->explode(' ')->filter()->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)));
        $requiredTypes = ApplicationForm::requiredDocuments($application);
        $acceptedCount = count($requiredTypes) - count($outstandingDocuments);
        // The documents have their own card, so their file rows are left out of the answers.
        $fileLabels = $application->documents->map(fn ($document): string => $document->document_type->label())->all();
        $submittedAt = $application->submitted_at?->forViewer()?->format('d M Y H:i');
        // Files the customer still has to send; ones only waiting for a decision are not theirs to fix.
        $toUpload = array_column(array_filter($outstandingDocuments, fn (array $document): bool => $document['state'] !== __('Waiting for your decision')), 'label');
        $requestMessage = $toUpload === [] ? null : __('Please upload these documents, then sign and submit your application again: :documents.', ['documents' => implode(', ', $toUpload)]);
    @endphp

    <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <x-breadcrumb :items="[
            __('Dashboard') => route('admin.dashboard'),
            __('Applications') => route('admin.application.index'),
            $application->reference => null,
        ]" />
        <x-back-button :back-route="route('admin.application.index')" />
    </div>

    {{-- Who, what and how long it has waited --}}
    <header class="{{ $card }} mb-5">
        <div class="flex flex-wrap items-center gap-4 px-5 py-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-accent/10 text-sm font-semibold text-accent" aria-hidden="true">
                {{ $initials->count() > 1 ? $initials->first().$initials->last() : $initials->first() }}
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-lg font-semibold text-heading">{{ $application->user?->name }}</h2>
                    <x-status :status="$status" />
                </div>
                <p class="mt-0.5 text-sm text-muted">{{ $application->type->label() }} · <span class="font-mono">{{ $application->reference }}</span></p>
            </div>
            <a href="{{ route('admin.application.signed-copy.show', $application->id) }}" class="{{ $small }} text-heading">
                <i class="fa fa-download mr-2" aria-hidden="true"></i>{{ __('Download signed PDF') }}
            </a>
        </div>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 border-t border-line px-5 py-3.5 text-sm md:grid-cols-[2fr_1fr_1fr_1fr_1fr]">
            <div class="col-span-2 md:col-span-1">
                <dt class="text-xs text-muted">{{ __('Email') }}</dt>
                <dd class="mt-0.5 break-words font-medium text-heading">{{ $application->user?->email }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">{{ __('Customer no.') }}</dt>
                <dd class="mt-0.5 font-mono font-medium text-heading">{{ $application->user?->customer_number }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">{{ __('Submitted') }}</dt>
                <dd class="mt-0.5 font-medium text-heading">{{ $submittedAt ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">{{ __('Waiting') }}</dt>
                <dd class="mt-0.5">@include('admin.application.partials.waiting')</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">{{ __('Reviewer') }}</dt>
                <dd class="mt-0.5 font-medium text-heading">{{ $application->assignee?->name ?? __('Not assigned') }}</dd>
            </div>
        </dl>
    </header>

    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-5">
            {{-- Documents: what the reviewer works through --}}
            <section class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h3 class="text-sm font-semibold text-heading">{{ __('Documents and selfie') }}</h3>
                    <p class="text-xs text-muted">{{ __(':accepted of :total required documents accepted', ['accepted' => $acceptedCount, 'total' => count($requiredTypes)]) }}</p>
                </div>
                <div class="h-1 bg-chip" aria-hidden="true">
                    <div class="h-1 bg-success" style="width: {{ count($requiredTypes) ? round($acceptedCount / count($requiredTypes) * 100) : 0 }}%"></div>
                </div>
                @can('kyc-document.view')
                    <ul class="divide-y divide-line">
                        @forelse ($application->documents->sortBy('id') as $document)
                            @php($file = route('admin.kyc-document.show', $document->id))
                            <li class="flex flex-wrap items-center gap-x-4 gap-y-3 px-5 py-3.5">
                                <a href="{{ $file }}" target="_blank" rel="noopener" class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-sm border border-line bg-chip">
                                    @if (str_starts_with((string) ($document->media?->variants['mime'] ?? ''), 'image/'))
                                        <img src="{{ $file }}" alt="{{ $document->document_type->label() }}" loading="lazy" class="h-full w-full object-cover">
                                    @else
                                        <i class="fa fa-file-lines text-lg text-muted" aria-hidden="true"></i>
                                    @endif
                                </a>
                                <div class="min-w-40 flex-1">
                                    <p class="text-sm font-medium text-heading">{{ $document->document_type->label() }}</p>
                                    <p class="break-all text-xs text-muted">{{ $document->media?->original_file }}{{ $document->captured_live ? ' · '.__('taken live') : '' }}</p>
                                    @if ($document->rejection_reason && $document->status->needsReplacement())
                                        <p class="mt-1 text-xs text-danger">{{ $document->rejection_reason }}</p>
                                    @endif
                                </div>
                                <x-status :status="$document->status" />
                                <a href="{{ $file }}" target="_blank" rel="noopener" class="{{ $small }} text-heading">{{ __('View') }}</a>
                                @if ($underReview)
                                    @can('kyc-document.approve')
                                        @if ($document->status !== DocumentStatusEnum::Accepted)
                                            <form action="{{ route('admin.kyc-document.approve', $document->id) }}" method="POST" class="axios_form">
                                                @csrf
                                                <x-submit-button :label="__('Accept')" class="px-3! py-1.5! text-xs!" />
                                            </form>
                                        @endif
                                    @endcan
                                    @can('kyc-document.reject')
                                        @if (! $document->status->needsReplacement())
                                            <details class="open:basis-full">
                                                <summary class="{{ $small }} text-danger">{{ __('Reject') }}</summary>
                                                <form action="{{ route('admin.kyc-document.reject', $document->id) }}" method="POST" class="axios_form mt-3 max-w-xl">
                                                    @csrf
                                                    <x-form.textarea name="reason" :text-area-id="'reject-'.$document->id" :label="__('Reason (the customer sees this)')" req />
                                                    <x-submit-button :label="__('Reject document')" />
                                                </form>
                                            </details>
                                        @endif
                                    @endcan
                                @endif
                            </li>
                        @empty
                            <li class="px-5 py-4 text-sm text-muted">{{ __('No documents uploaded.') }}</li>
                        @endforelse
                    </ul>
                @else
                    <p class="px-5 py-4 text-sm text-muted">{{ __('You do not have permission to view documents.') }}</p>
                @endcan
            </section>

            {{-- Application answers --}}
            <section class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h3 class="text-sm font-semibold text-heading">{{ __('Application details') }}</h3>
                </div>
                <div class="grid gap-x-8 gap-y-6 px-5 py-5 md:grid-cols-2">
                    @foreach ($sections as $section)
                        @php($isDocuments = $section['title'] === 'Documents and Identity Verification')
                        @php($rows = $isDocuments ? array_filter($section['rows'], fn (array $row): bool => ! in_array($row[0], $fileLabels, true)) : $section['rows'])
                        @continue($rows === [] && $section['groups'] === [])
                        <div>
                            <h4 class="mb-2 border-b border-line pb-2 text-xs font-semibold uppercase tracking-wider text-muted">{{ $isDocuments ? __('Identity') : $section['title'] }}</h4>
                            <dl class="space-y-2 text-sm">
                                @foreach ($rows as [$label, $value])
                                    <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-3">
                                        <dt class="text-muted">{{ $label }}</dt>
                                        <dd class="break-words font-medium text-heading">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                            @foreach ($section['groups'] as $group)
                                <p class="mt-3 text-xs font-semibold text-muted">{{ $group['title'] }}</p>
                                <dl class="mt-2 space-y-2 text-sm">
                                    @foreach ($group['rows'] as [$label, $value])
                                        <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-3">
                                            <dt class="text-muted">{{ $label }}</dt>
                                            <dd class="break-words font-medium text-heading">{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h3 class="text-sm font-semibold text-heading">{{ __('History') }}</h3>
                </div>
                <ol class="px-5 py-4 text-sm">
                    @foreach ($application->statusHistories->sortByDesc('id') as $history)
                        <li class="relative border-l border-line pb-4 pl-5 last:border-transparent last:pb-0">
                            <span @class(['absolute top-1.5 -left-[4.5px] h-2 w-2 rounded-full', 'bg-accent' => $loop->first, 'bg-line-strong' => ! $loop->first]) aria-hidden="true"></span>
                            <p class="font-medium text-heading">{{ $history->to_status->label() }}</p>
                            <p class="text-xs text-muted">{{ $history->created_at?->forViewer()?->format('d M Y H:i') }} · {{ $history->actor_type === 'admin' ? ($history->admin?->name ?? __('Administrator')) : __('Customer') }}</p>
                            @if ($history->note)
                                <p class="mt-1 whitespace-pre-line text-body">{{ $history->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <aside class="space-y-5">
            @if ($application->account)
                <section class="{{ $card }}">
                    <div class="{{ $cardHead }}">
                        <h3 class="text-sm font-semibold text-heading">{{ __('Account') }}</h3>
                        @if (! \App\Support\AdminPageIndex::HIDE_MONEY_SCREENS && auth('admin')->user()->can('account.view'))
                            <a href="{{ route('admin.account.show', $application->account->id) }}" class="text-xs font-semibold text-accent hover:underline">{{ __('Balance and statement') }}</a>
                        @endif
                    </div>
                    <dl class="space-y-2 px-5 py-4 text-sm">
                        @foreach ([__('Account number') => $application->account->account_number, __('Payment reference') => $application->account->payment_reference, __('Currency') => $application->account->currency->value, __('Status') => $application->account->status->label(), __('Opened') => $application->account->opened_at->forViewer()->format('d M Y')] as $label => $value)
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">{{ $label }}</dt>
                                <dd class="font-medium text-heading">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            <section class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h3 class="text-sm font-semibold text-heading">{{ __('Decision') }}</h3>
                </div>
                <div class="space-y-3 px-5 py-4">
                    @if ($outstandingDocuments !== [] && ! $application->account && $status->nextStatuses() !== [])
                        <div class="rounded-sm border border-warning/40 bg-warning/10 px-3.5 py-3">
                            <p class="text-xs font-semibold text-warning">{{ __('Required documents not accepted yet') }}</p>
                            <ul class="mt-2 space-y-1.5 text-xs">
                                @foreach ($outstandingDocuments as $document)
                                    <li class="flex justify-between gap-3">
                                        <span class="text-body">{{ $document['label'] }}</span>
                                        <span class="shrink-0 text-muted">{{ $document['state'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($status->canMoveTo(Status::UnderReview))
                        @can('application.update')
                            <form action="{{ route('admin.application.start-review', $application->id) }}" method="POST" class="axios_form">
                                @csrf
                                <x-submit-button :label="$status === Status::OnHold ? __('Resume review') : __('Start review')" class="w-full" />
                            </form>
                        @endcan
                    @endif

                    @if ($underReview)
                        @can('application.approve')
                            <details>
                                <summary class="{{ $button }} {{ $outstandingDocuments === [] ? 'bg-accent text-on-accent hover:bg-accent-hover' : 'border border-dashed border-line text-muted' }}">
                                    <i class="fa fa-check" aria-hidden="true"></i>{{ __('Approve') }}
                                </summary>
                                <form action="{{ route('admin.application.approve', $application->id) }}" method="POST" class="axios_form mt-3">
                                    @csrf
                                    <x-form.select name="currency" :label="__('Account currency')" :options="\App\Enums\CurrencyEnum::options()" :placeholder="__('Choose a currency')" req col="col-span-12" />
                                    <x-form.textarea name="reason" text-area-id="approve-reason" :label="__('Reason (internal)')" req />
                                    <x-submit-button :label="__('Approve and open account')" class="w-full" />
                                </form>
                            </details>
                        @endcan
                        @can('application.request-info')
                            <details @if ($toUpload !== []) open @endif>
                                <summary class="{{ $toUpload === [] ? $secondary : $button.' bg-accent text-on-accent hover:bg-accent-hover' }}">
                                    {{ $toUpload === [] ? __('Request more information') : trans_choice('Ask the customer for :count document|Ask the customer for :count documents', count($toUpload), ['count' => count($toUpload)]) }}
                                </summary>
                                <form action="{{ route('admin.application.request-info', $application->id) }}" method="POST" class="axios_form mt-3">
                                    @csrf
                                    <x-form.textarea name="message" text-area-id="request-message" :label="__('Message to the customer')" :value="$requestMessage" rows="5" req />
                                    <fieldset class="mb-4 text-sm text-body">
                                        <legend class="mb-1.5 font-medium text-heading">{{ __('Also let the customer correct (optional)') }}</legend>
                                        @foreach (array_diff(ApplicationForm::dataSteps($application->type), ['documents']) as $step)
                                            <label class="mr-4 inline-flex items-center gap-2"><input type="checkbox" name="steps[]" value="{{ $step }}" class="accent-accent"> {{ str($step)->headline() }}</label>
                                        @endforeach
                                    </fieldset>
                                    <p class="mb-3 text-xs text-muted">{{ __('The customer can always upload documents; tick a box only if their answers are wrong too.') }}</p>
                                    <x-submit-button :label="__('Send request to the customer')" class="w-full" />
                                </form>
                            </details>
                        @endcan
                    @endif

                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([['application.hold', Status::OnHold, 'admin.application.hold', __('Put on hold'), 'text-heading'], ['application.reject', Status::Declined, 'admin.application.reject', __('Decline'), 'text-danger']] as [$permission, $to, $route, $label, $tone])
                            @if ($status->canMoveTo($to) && $admin->can($permission))
                                <details class="open:col-span-2">
                                    <summary class="{{ $button }} border border-line hover:bg-chip {{ $tone }}">{{ $label }}</summary>
                                    <form action="{{ route($route, $application->id) }}" method="POST" class="axios_form mt-3">
                                        @csrf
                                        <x-form.textarea name="reason" :text-area-id="$to->value.'-reason'" :label="__('Reason (internal)')" req />
                                        <x-submit-button :label="$label" class="w-full" />
                                    </form>
                                </details>
                            @endif
                        @endforeach
                    </div>

                    @if ($status->nextStatuses() === [])
                        <p class="text-sm text-muted">{{ __('This application is closed.') }}</p>
                    @elseif ($status === Status::MoreInformationRequired)
                        <p class="text-sm text-muted">{{ __('Waiting for the customer.') }}</p>
                    @endif
                </div>
            </section>

            @can('application.assign')
                <section class="{{ $card }}">
                    <div class="{{ $cardHead }}">
                        <h3 class="text-sm font-semibold text-heading">{{ __('Assign reviewer') }}</h3>
                    </div>
                    <form action="{{ route('admin.application.assign', $application->id) }}" method="POST" class="axios_form px-5 py-4">
                        @csrf
                        <x-form.select name="admin_id" :options="$reviewers" :selected="$application->assigned_admin_id" :placeholder="__('Choose a reviewer')" col="col-span-12" />
                        <x-submit-button :label="__('Assign')" class="w-full" />
                    </form>
                </section>
            @endcan

            <section class="{{ $card }}">
                <div class="{{ $cardHead }}">
                    <h3 class="text-sm font-semibold text-heading">{{ __('Internal notes') }}</h3>
                    <p class="text-xs text-muted">{{ __('Never shown to the customer.') }}</p>
                </div>
                <div class="space-y-3 px-5 py-4">
                    @foreach ($application->notes->sortByDesc('id') as $note)
                        <div class="rounded-sm bg-chip px-3.5 py-2.5 text-sm">
                            <p class="whitespace-pre-line text-body">{{ $note->body }}</p>
                            <p class="mt-1 text-xs text-muted">{{ $note->admin?->name }} · {{ $note->created_at?->forViewer()?->format('d M Y H:i') }}</p>
                        </div>
                    @endforeach
                    @can('application.update')
                        <form action="{{ route('admin.application.note', $application->id) }}" method="POST" class="axios_form">
                            @csrf
                            <x-form.textarea name="body" text-area-id="note-body" :label="__('New note')" req />
                            <x-submit-button :label="__('Add note')" class="w-full" />
                        </form>
                    @endcan
                </div>
            </section>
        </aside>
    </div>
@endsection
