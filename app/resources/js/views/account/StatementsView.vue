<template>
    <div class="w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <h1 class="mb-6 text-2xl font-semibold tracking-tight text-heading">Statements</h1>

        <form class="grid items-start gap-6 lg:grid-cols-2" @submit.prevent="download(from, to)">
            <section class="border border-line bg-card px-5 py-5 sm:px-6">
            <h2 class="text-base font-medium text-heading">Monthly statement</h2>
            <p class="mt-0.5 text-sm text-muted">A PDF with your opening balance, every entry and your closing balance.</p>
            <ul class="mt-4 flex flex-wrap gap-2">
                <li v-for="month in months" :key="month.from">
                    <button type="button" :class="monthButton" :disabled="busy" @click="download(month.from, month.to)">{{ month.label }}</button>
                </li>
            </ul>
            </section>

            <section class="border border-line bg-card px-5 py-5 sm:px-6">
            <h2 class="text-base font-medium text-heading">Any period, up to one year</h2>
            <div class="mt-4 grid gap-x-4 sm:grid-cols-2">
                <DatePicker v-model="from" title="From" field="from" input-id="statement-from" year-range="-10:+0" disable-future-dates req />
                <DatePicker v-model="to" title="To" field="to" input-id="statement-to" year-range="-10:+0" disable-future-dates req />
            </div>
            <button
                type="submit"
                :disabled="busy || !from || !to"
                class="cursor-pointer rounded-sm bg-cta px-5 py-2.5 text-sm font-semibold text-on-accent hover:bg-cta-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-accent disabled:cursor-default disabled:opacity-50"
            >
                {{ busy ? 'Preparing…' : 'Download PDF' }}
            </button>
            <p v-if="error" class="mt-3 text-sm text-danger" role="alert">{{ error }}</p>
            </section>
        </form>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import DatePicker from '@/components/form/DatePicker.vue';
import AccountService from '@/services/account.js';

/** /account/statements — PDF statements by month or by date range. */
const from = ref('');
const to = ref('');
const busy = ref(false);
const error = ref('');
const monthButton =
    'cursor-pointer rounded-sm border border-line-strong px-3 py-1.5 text-sm text-heading hover:bg-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-50';

const day = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

// The last six months, this one first (up to today).
const today = new Date();
const months = Array.from({ length: 6 }, (_, back) => {
    const first = new Date(today.getFullYear(), today.getMonth() - back, 1);
    const last = new Date(today.getFullYear(), today.getMonth() - back + 1, 0);

    return { label: first.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }), from: day(first), to: day(back ? last : today) };
});

async function download(start, end) {
    busy.value = true;
    error.value = '';

    try {
        const response = await AccountService.statement(start, end);
        const url = URL.createObjectURL(response.data);
        const link = Object.assign(document.createElement('a'), { href: url, download: `statement-${start}-to-${end}.pdf` });
        link.click();
        URL.revokeObjectURL(url);
    } catch (failure) {
        // The answer is asked for as a file, so an error message arrives as one too.
        const body = await failure.response?.data?.text?.().then(JSON.parse).catch(() => null);
        error.value = Object.values(body?.errors ?? {})[0]?.[0] ?? body?.message ?? 'The statement could not be prepared. Please try again.';
    } finally {
        busy.value = false;
    }
}
</script>
