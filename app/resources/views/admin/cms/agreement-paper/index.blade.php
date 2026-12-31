@extends('admin.layout.master')
@section('title', $title ?? __('Agreement Paper'))
@section('content')
    <div class="mb-4">
        <x-breadcrumb :items="[
            __('Dashboard') => route('admin.dashboard'),
            __('Agreement Paper') => null,
        ]" />
    </div>

    <form action="{{ route('admin.agreement-paper.update') }}" method="POST" class="axios_form">
        <fieldset class="contents space-y-6" @cannot('agreement-paper.update') disabled @endcannot>
        @cannot('agreement-paper.update')
            <div class="rounded-sm border border-warning/30 bg-warning/10 px-4 py-3 text-sm text-warning">{{ __('You can view these texts, but you do not have permission to change them.') }}</div>
        @endcannot

        @csrf

        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-semibold text-heading">{{ __('Agreement Paper') }}</h2>
                <p class="mt-0.5 text-sm text-muted">{{ __('The texts on the signed agreement PDF and in the "application received" email.') }}</p>
            </div>
            @can('agreement-paper.update')
                <x-submit-button :label="__('Save Changes')" />
            @endcan
        </div>

        <div class="rounded-sm border border-line bg-card p-6">
            <h3 class="mb-2 text-sm font-semibold text-heading">{{ __('Agreement the customer signs on the website') }}</h3>
            <p class="text-sm text-muted">
                {{ __('This is the "Account agreement" page. A customer reads it before signing, and it is saved with their signature.') }}
                @if ($agreementPageId && auth('admin')->user()?->can('page.update'))
                    <a href="{{ route('admin.page.edit', $agreementPageId) }}" class="font-medium text-accent hover:underline">{{ __('Edit the Account agreement page') }}</a>
                @endif
            </p>
        </div>

        <div class="rounded-sm border border-line bg-card p-6">
            <h3 class="mb-5 text-sm font-semibold text-heading">{{ __('Texts on the paper') }}</h3>
            <div class="grid grid-cols-1 gap-x-6 md:grid-cols-12">
                <x-form.textarea name="agreement_pdf_text" text-area-id="agreementPdfText" :value="old('agreement_pdf_text', $agreement['pdf_agreement_text'])" :label="__('Agreement text on the PDF')" :placeholder="__('Write the agreement as it should be printed on the PDF. Use headings, lists and bold; leave empty to print the website text.')" :quill="true" toolbar="page" col="col-span-12" />
                <p class="col-span-12 -mt-3 mb-4 text-xs text-muted">{{ __('The text printed in the Electronic Signature part of the signed PDF. Leave empty to print the same text the customer read and signed on the website (the "Account agreement" page). The signed record below it (version and SHA-256) always refers to the website text the customer signed.') }}</p>
                <x-form.textarea name="agreement_consent_text" :value="$agreement['consent_text']" :label="__('Consent sentence')" rows="3" col="col-span-12" />
                <p class="col-span-12 -mt-3 mb-4 text-xs text-muted">{{ __('Shown above the signature box and printed on the signed PDF. A change applies to agreements signed after you save; agreements already signed keep the wording the customer signed. The agreement text itself is the "Account agreement" page in Website → Pages.') }}</p>
                <x-form.textarea name="agreement_next_steps_text" :value="$agreement['next_steps_text']" :label="__('What happens next (PDF)')" rows="3" col="col-span-12" />
                <p class="col-span-12 -mt-3 mb-4 text-xs text-muted">{{ __('Shown in the Application Review part of the signed PDF. Leave empty to use the standard wording.') }}</p>
                <x-form.textarea name="email_next_steps_text" :value="$agreement['email_next_steps_text']" :label="__('What happens next (email)')" rows="3" col="col-span-12" />
                <p class="col-span-12 -mt-3 text-xs text-muted">{{ __('Shown in the "application received" email. Leave empty to use the standard wording.') }}</p>
            </div>
        </div>
        </fieldset>
    </form>
@endsection
