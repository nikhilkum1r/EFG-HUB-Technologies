<template>
    <div class="w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <h1 class="mb-6 text-2xl font-semibold tracking-tight text-heading">Transactions</h1>

        <form class="grid items-end gap-x-4 border border-line bg-card px-5 pt-5 pb-1 sm:grid-cols-3 sm:px-6" @submit.prevent>
            <Select v-model="filters.type" title="Type" field="type" input-id="filter-type" :options="types" placeholder="All types" />
            <DatePicker v-model="filters.from" title="From" field="from" input-id="filter-from" year-range="-10:+0" disable-future-dates />
            <DatePicker v-model="filters.to" title="To" field="to" input-id="filter-to" year-range="-10:+0" disable-future-dates />
        </form>
        <button v-if="filtered" type="button" class="mt-2 cursor-pointer text-sm font-medium text-accent hover:underline" @click="reset">Clear filters</button>

        <LoadingBlock v-if="!result" class="py-16" />

        <template v-else>
            <section v-if="result.pending.length" class="mt-6 border border-warning bg-card" aria-labelledby="pending-heading">
                <h2 id="pending-heading" class="border-b border-line px-5 py-4 text-base font-medium text-heading sm:px-6">Pending</h2>
                <TransactionList :rows="result.pending" :currency="result.currency" />
            </section>

            <section class="mt-6 border border-line bg-card" aria-label="History" :aria-busy="loading">
                <TransactionList :rows="result.transactions" :currency="result.currency" :empty="filtered ? 'Nothing matches these filters.' : 'No transactions yet.'" />
            </section>

            <div v-if="result.last_page > 1" class="mt-4 flex items-center justify-between gap-3 text-sm">
                <button type="button" :class="pageButton" :disabled="loading || result.page <= 1" @click="load(result.page - 1)">Previous</button>
                <p class="text-muted">Page {{ result.page }} of {{ result.last_page }}</p>
                <button type="button" :class="pageButton" :disabled="loading || result.page >= result.last_page" @click="load(result.page + 1)">Next</button>
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import LoadingBlock from '@/components/site/LoadingBlock.vue';
import DatePicker from '@/components/form/DatePicker.vue';
import TransactionList from '@/components/account/TransactionList.vue';
import AccountService from '@/services/account.js';
import { useValidationStore } from '@/stores/validationStore.js';

/** /account/transactions — posted entries with filters by type and date, newest first. */
const validation = useValidationStore();
const result = ref(null);
const loading = ref(false);
const filters = reactive({ type: '', from: '', to: '' });
const types = [
    { value: '', label: 'All types' },
    { value: 'deposit', label: 'Deposit' },
    { value: 'adjustment', label: 'Adjustment' },
    { value: 'reversal', label: 'Reversal' },
];
const filtered = computed(() => Object.values(filters).some(Boolean));
const pageButton =
    'cursor-pointer rounded-sm border border-line-strong px-3 py-1.5 font-medium text-heading hover:bg-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-accent disabled:cursor-default disabled:opacity-40';
let latest = 0;

async function load(page = 1) {
    const request = ++latest;
    loading.value = true;
    validation.clear();

    try {
        const response = await AccountService.transactions({ ...filters, page });

        // A slower, older answer must not replace a newer one.
        if (request === latest) {
            result.value = response.data.data;
        }
    } catch (failure) {
        validation.setErrors(failure.response?.data?.errors);
    } finally {
        loading.value = false;
    }
}

function reset() {
    Object.assign(filters, { type: '', from: '', to: '' });
}

watch(filters, () => load());
onMounted(() => load());
</script>
