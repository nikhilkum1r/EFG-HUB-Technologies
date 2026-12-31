<template>
    <form novalidate @submit.prevent="submit">
        <RadioGroup v-model="form.salutation" title="Salutation" field="salutation" :options="salutations" req inline />

        <Input v-model="form.first_name" title="First name" field="first_name" input-id="contact-first-name" autocomplete="given-name" req />
        <Input v-model="form.last_name" title="Last name" field="last_name" input-id="contact-last-name" autocomplete="family-name" req />

        <Input
            v-model="form.phone"
            title="Phone (optional)"
            field="phone"
            input-id="contact-phone"
            type="tel"
            autocomplete="tel"
            placeholder="Include the country code, e.g. +41793216598"
        />
        <Input v-model="form.email" title="E-mail" field="email" input-id="contact-email" type="email" autocomplete="email" req />

        <CountrySelect v-model="form.country" title="Country of residence" field="country" input-id="contact-country" req />
        <Input v-model="form.state" title="State / Province (optional)" field="state" input-id="contact-state" autocomplete="address-level1" />
        <Input v-model="form.city" title="City (optional)" field="city" input-id="contact-city" autocomplete="address-level2" />

        <Select
            v-model="form.referral_source"
            title="How did you hear about us? (optional)"
            field="referral_source"
            input-id="contact-referral"
            :options="referralSources"
        />
        <Input
            v-if="form.referral_source === 'other'"
            v-model="form.referral_other"
            title="If other, please specify (optional)"
            field="referral_other"
            input-id="contact-referral-other"
        />

        <Textarea
            v-model="form.message"
            title="Tell us more about your needs (optional)"
            field="message"
            input-id="contact-message"
            :rows="6"
            :maxlength="5000"
        />

        <details class="mb-5 border-y border-line">
            <summary class="cursor-pointer py-4 text-base text-heading">Legal note</summary>
            <div class="space-y-3 pb-4 text-sm leading-relaxed text-muted">
                <p>
                    The details you enter are used to answer your enquiry. Email is not a fully secure channel, so please do not send passwords, card numbers,
                    one-time codes or identity documents.
                </p>
                <p>Sending this form does not open an account and does not create a client relationship. Nothing sent in reply is investment or legal advice.</p>
            </div>
        </details>

        <Checkbox v-model="form.consent" field="consent" input-id="contact-consent">
            <span class="font-semibold text-heading">Confirmation *</span><br />
            I confirm that I have read the legal note above and accept the
            <RouterLink :to="{ name: 'terms' }" target="_blank" class="text-accent hover:underline">terms of use</RouterLink>
            and the
            <RouterLink :to="{ name: 'privacy' }" target="_blank" class="text-accent hover:underline">privacy policy</RouterLink>.
        </Checkbox>

        <p v-if="sent" role="status" class="mb-4 border-l-2 border-accent bg-section px-4 py-3 text-sm text-heading">
            Thank you. Your enquiry has been sent and we have emailed you a confirmation.
        </p>

        <Button title="Submit" loading-text="Sending…" />
    </form>
</template>

<script setup>
import { getCurrentInstance, reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import CountrySelect from '@/components/form/CountrySelect.vue';
import CmsService from '@/services/cms.js';

const { proxy } = getCurrentInstance();

const salutations = [
    { value: 'mrs_ms', label: 'Mrs / Ms' },
    { value: 'mr', label: 'Mr' },
    { value: 'other', label: 'Other' },
];

const referralSources = [
    { value: 'online_advert', label: 'Advert – online' },
    { value: 'print_advert', label: 'Advert – print' },
    { value: 'facebook', label: 'Facebook' },
    { value: 'linkedin', label: 'LinkedIn' },
    { value: 'search_engine', label: 'Search engine' },
    { value: 'x', label: 'X (Twitter)' },
    { value: 'word_of_mouth', label: 'Word of mouth' },
    { value: 'other', label: 'Other' },
];

const emptyForm = () => ({
    salutation: '',
    first_name: '',
    last_name: '',
    phone: '',
    email: '',
    country: '',
    state: '',
    city: '',
    referral_source: '',
    referral_other: '',
    message: '',
    consent: false,
});

const form = reactive(emptyForm());
const sent = ref(false);

/**
 * POST /api/v1/contact through the global crud store(): it shows the spinner,
 * puts 422 errors under each field and toasts the server's thank-you message.
 */
async function submit() {
    sent.value = false;

    const body = await proxy.store(CmsService.contactUrl, { ...form });

    if (body?.success === true) {
        Object.assign(form, emptyForm());
        sent.value = true;
    }
}
</script>
