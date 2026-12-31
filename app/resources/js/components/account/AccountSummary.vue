<template>
    <LoadingBlock v-if="!overview" class="py-16" />

    <template v-else-if="overview.account">
        <section class="space-y-4" aria-labelledby="account-heading">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <h2 id="account-heading" class="font-medium text-heading">{{ overview.account.type_label }}</h2>
                <p class="font-mono text-muted">{{ overview.account.masked_number }} · {{ overview.account.currency }}</p>
                <p class="inline-flex items-center gap-2 font-medium text-success">
                    <span class="h-2 w-2 rounded-full bg-success" aria-hidden="true"></span>
                    {{ overview.account.status_label }}
                </p>
            </div>

            <dl class="grid gap-4 sm:grid-cols-3">
                <div v-for="balance in balances" :key="balance.label" class="border border-line bg-card px-5 py-4">
                    <dt class="text-sm text-muted">{{ balance.label }}</dt>
                    <dd class="mt-1 text-2xl font-semibold tracking-tight text-heading">{{ overview.account.currency }} {{ balance.amount }}</dd>
                    <dd class="mt-1 text-xs text-muted">{{ balance.note }}</dd>
                </div>
            </dl>

            <div class="flex flex-wrap items-center justify-between gap-4 border border-line bg-card px-5 py-4">
                <div>
                    <p class="text-xs text-muted">Your payment reference — put it on every bank transfer to us</p>
                    <div class="mt-1 flex flex-wrap items-center gap-3">
                        <p class="font-mono text-lg font-medium text-heading">{{ overview.account.payment_reference }}</p>
                        <button
                            type="button"
                            class="cursor-pointer rounded-sm border border-line-strong px-3 py-1 text-xs font-medium text-heading hover:border-accent hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                            @click="copyReference"
                        >
                            <span aria-live="polite">{{ copied ? 'Copied' : 'Copy' }}</span>
                        </button>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-3 text-sm">
                    <RouterLink :to="{ name: 'account-statements' }" class="font-medium text-accent hover:underline">Download a statement</RouterLink>
                    <RouterLink
                        :to="{ name: 'account-deposit' }"
                        class="inline-flex rounded-sm bg-cta px-5 py-2.5 font-semibold text-on-accent hover:bg-cta-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                    >
                        Make a deposit
                    </RouterLink>
                </div>
            </div>
        </section>

        <section v-if="isNew" class="border border-line bg-card" aria-labelledby="start-heading">
            <h2 id="start-heading" class="border-b border-line px-5 py-4 text-base font-medium text-heading sm:px-6">Make your first deposit</h2>
            <ol class="space-y-4 px-5 py-5 text-sm sm:px-6">
                <li v-for="(step, index) in firstSteps" :key="step" class="flex gap-3">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-accent text-xs font-semibold text-accent" aria-hidden="true">{{ index + 1 }}</span>
                    <p class="pt-0.5 text-body">{{ step }}</p>
                </li>
            </ol>
        </section>

        <section v-for="list in lists" :key="list.title" class="border border-line bg-card">
            <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
                <h2 class="text-base font-medium text-heading">{{ list.title }}</h2>
                <RouterLink v-if="list.rows.length" :to="{ name: 'account-transactions' }" class="text-sm font-medium text-accent hover:underline">See all</RouterLink>
            </div>
            <TransactionList :rows="list.rows" :currency="overview.account.currency" :empty="list.empty" />
        </section>
    </template>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import LoadingBlock from '@/components/site/LoadingBlock.vue';
import TransactionList from '@/components/account/TransactionList.vue';
import AccountService from '@/services/account.js';

/** The dashboard of an open account: balances from the ledger, deposits and activity. */
const overview = ref(null);

const copied = ref(false);

const firstSteps = [
    'Open “Make a deposit” to see the bank details to pay to.',
    'Send a bank transfer and include your payment reference, so we know the money is yours.',
    'We add it to your balance once we find it on our bank statement. You will get a notification.',
];

const balances = computed(() => [
    { label: 'Available', amount: overview.value.balances.available, note: 'Ready to use' },
    { label: 'Pending', amount: overview.value.balances.pending, note: 'Received, not yet confirmed' },
    { label: 'Held', amount: overview.value.balances.held, note: 'Set aside, not available to use' },
]);

const isNew = computed(() => overview.value.recent_activity.length === 0 && overview.value.balances.pending === '0.00');

/** Deposits get their own list only when the recent activity also holds something else. */
const lists = computed(() => {
    const { recent_activity: recent, latest_deposits: deposits } = overview.value;

    if (isNew.value) {
        return [];
    }

    const activity = { title: 'Recent activity', rows: recent, empty: 'No activity yet.' };

    if (!deposits.length || JSON.stringify(deposits) === JSON.stringify(recent)) {
        return [activity];
    }

    return [{ title: 'Latest confirmed deposits', rows: deposits, empty: '' }, activity];
});

async function copyReference() {
    await navigator.clipboard.writeText(overview.value.account.payment_reference);
    copied.value = true;
    window.setTimeout(() => (copied.value = false), 2000);
}

onMounted(async () => {
    overview.value = (await AccountService.overview()).data.data;
});
</script>
