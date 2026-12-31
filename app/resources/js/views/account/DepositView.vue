<template>
    <div class="w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <h1 class="mb-6 text-2xl font-semibold tracking-tight text-heading">Make a deposit</h1>

        <LoadingBlock v-if="!overview" class="py-16" />

        <p v-else-if="!overview.account" class="border border-line bg-card px-6 py-6 text-sm text-muted">You can make a deposit once your account is open.</p>

        <template v-else>
            <div class="grid items-start gap-6 xl:grid-cols-2">
            <section class="border border-line bg-card" aria-labelledby="pay-heading">
                <div class="border-b border-line px-5 py-4 sm:px-6">
                    <h2 id="pay-heading" class="text-base font-medium text-heading">Pay by bank transfer to</h2>
                    <p class="mt-0.5 text-sm text-muted">Always include your payment reference, so we know the money is yours.</p>
                </div>
                <dl v-if="overview.bank_details" class="grid gap-4 px-5 py-5 text-sm sm:grid-cols-2 sm:px-6">
                    <div v-for="row in payTo" :key="row.label">
                        <dt class="text-xs text-muted">{{ row.label }}</dt>
                        <dd class="mt-0.5 break-all text-heading" :class="{ 'font-mono text-lg': row.mono }">{{ row.value }}</dd>
                    </div>
                </dl>
                <p v-else class="px-5 py-5 text-sm text-muted sm:px-6">Our bank details are not available yet. Please contact us before you pay.</p>
            </section>

            <form class="border border-line bg-card px-5 py-5 sm:px-6" @submit.prevent="send">
                <h2 class="text-base font-medium text-heading">Tell us you have paid (optional)</h2>
                <p class="mt-0.5 text-sm text-muted">This does not add money to your account. We credit it after we find it on our bank statement.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="text-sm text-heading">
                        Amount ({{ overview.account.currency }})
                        <input v-model="form.amount" type="text" inputmode="decimal" placeholder="0.00" required :class="fieldClass" />
                    </label>
                    <DatePicker v-model="form.paidOn" title="Date you paid" field="paid_on" input-id="deposit-paid-on" year-range="-5:+0" disable-future-dates req />
                    <label class="text-sm text-heading sm:col-span-2">
                        Receipt (optional, JPG, PNG or PDF, up to 5 MB)
                        <input ref="receiptInput" type="file" accept=".jpg,.jpeg,.png,.pdf" :class="fieldClass" />
                    </label>
                </div>
                <button
                    type="submit"
                    :disabled="busy"
                    class="mt-4 cursor-pointer rounded-sm bg-cta px-5 py-2.5 text-sm font-semibold text-on-accent hover:bg-cta-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-50"
                >
                    I have paid
                </button>
                <p v-if="message" class="mt-3 text-sm" :class="failed ? 'text-danger' : 'text-body'" role="status">{{ message }}</p>
            </form>
            </div>

            <section class="mt-6 border border-line bg-card" aria-labelledby="deposits-heading">
                <h2 id="deposits-heading" class="border-b border-line px-5 py-4 text-base font-medium text-heading sm:px-6">Your deposits</h2>
                <ul v-if="overview.deposits.length" class="divide-y divide-line">
                    <li v-for="deposit in overview.deposits" :key="deposit.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm sm:px-6">
                        <div>
                            <p class="font-medium text-heading">{{ deposit.currency }} {{ deposit.amount }}</p>
                            <p class="text-xs text-muted">{{ formatDate(deposit.date) }}</p>
                        </div>
                        <span class="text-xs font-medium" :class="tones[deposit.status] ?? 'text-muted'">{{ deposit.status_label }}</span>
                    </li>
                </ul>
                <p v-else class="px-5 py-4 text-sm text-muted sm:px-6">No deposits yet.</p>
            </section>
        </template>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import LoadingBlock from '@/components/site/LoadingBlock.vue';
import DepositService from '@/services/deposit.js';
import DatePicker from '@/components/form/DatePicker.vue';

/** /account/deposit — where to pay, "I have paid", and the deposits so far. */
const overview = ref(null);
const form = reactive({ amount: '', paidOn: '' });
const receiptInput = ref(null);
const busy = ref(false);
const message = ref('');
const failed = ref(false);

const fieldClass =
    'mt-1.5 block w-full rounded-sm border border-line-strong bg-field px-3 py-2 text-sm text-body focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30';
const tones = { confirmed: 'text-success', pending_bank_confirmation: 'text-warning', reversed: 'text-danger', rejected: 'text-danger' };

const payTo = computed(() => {
    const bank = overview.value.bank_details;

    return [
        { label: 'Beneficiary', value: bank.bank_beneficiary },
        { label: 'Bank', value: bank.bank_name },
        { label: 'IBAN or account number', value: bank.bank_iban, mono: true },
        { label: 'BIC / SWIFT', value: bank.bank_bic, mono: true },
        { label: 'Your payment reference', value: overview.value.account.payment_reference, mono: true },
        { label: 'Currency', value: overview.value.account.currency },
    ].filter((row) => row.value);
});

async function send() {
    busy.value = true;
    message.value = '';
    failed.value = false;

    try {
        const response = await DepositService.declare(form.amount, form.paidOn, receiptInput.value?.files[0]);
        overview.value = response.data.data;
        message.value = response.data.message;
        form.amount = '';
        form.paidOn = '';
        receiptInput.value.value = '';
    } catch (failure) {
        failed.value = true;
        message.value = Object.values(failure.response?.data?.errors ?? {})[0]?.[0] ?? failure.response?.data?.message ?? failure.message;
    } finally {
        busy.value = false;
    }
}

const formatDate = (iso) => new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });

onMounted(async () => {
    overview.value = (await DepositService.overview()).data.data;
});
</script>
