{{-- The figures of one bank statement line, for recording and for correcting. --}}
@php($third = 'col-span-12 md:col-span-4')
<x-form.date-picker name="value_date" :label="__('Value date')" :value="$transaction?->value_date->toDateString()" :max="now()->forViewer()->toDateString()" req :col="$third" />
<x-form.input name="amount" :label="__('Amount')" :value="$transaction ? number_format((float) $transaction->amount, 2, '.', '') : null" inputmode="decimal" placeholder="0.00" req :col="$third" />
<x-form.select name="currency" :label="__('Currency')" :options="\App\Enums\CurrencyEnum::options()" :selected="$transaction?->currency" :placeholder="__('Choose')" req :col="$third" />
<x-form.input name="payer_name" :label="__('Payer name')" :value="$transaction?->payer_name" req :col="$third" />
<x-form.input name="reference_text" :label="__('Reference on the statement')" :value="$transaction?->reference_text" col="col-span-12 md:col-span-8" />
