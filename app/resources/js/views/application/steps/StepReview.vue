<template>
    <form id="step-form" novalidate @submit.prevent="emit('go', 'signature')">
        <p class="mb-6 text-sm text-muted">Please check everything before you sign. {{ application.status === 'draft' ? 'You can change any section.' : 'Change what our team asked for, then sign again.' }}</p>

        <div class="grid gap-4">
            <section v-for="section in sections" :key="section.step" class="border border-line bg-card px-5 py-5 sm:px-6" :aria-labelledby="`review-${section.step}`">
                <div class="mb-3 flex items-center justify-between gap-4">
                    <h2 :id="`review-${section.step}`" class="text-base font-medium text-heading">{{ stepTitles[section.step] }}</h2>
                    <button v-if="application.editable_steps.includes(section.step)" type="button" class="cursor-pointer text-sm font-medium text-accent hover:underline" @click="emit('go', section.step)">
                        Edit<span class="sr-only"> {{ stepTitles[section.step] }}</span>
                    </button>
                </div>
                <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[12rem_1fr]">
                    <template v-for="row in section.rows" :key="row.label">
                        <dt class="text-muted">{{ row.label }}</dt>
                        <dd class="mb-2 text-body sm:mb-0">{{ row.value || '—' }}</dd>
                    </template>
                </dl>
            </section>

            <section class="border border-line bg-card px-5 py-5 sm:px-6" aria-labelledby="review-files">
                <div class="mb-3 flex items-center justify-between gap-4">
                    <h2 id="review-files" class="text-base font-medium text-heading">Uploaded documents</h2>
                    <button type="button" class="cursor-pointer text-sm font-medium text-accent hover:underline" @click="emit('go', 'documents')">Edit<span class="sr-only"> uploaded documents</span></button>
                </div>
                <ul class="space-y-1 text-sm">
                    <li v-for="document in application.documents" :key="document.id" class="flex items-center gap-2">
                        <SiteIcon name="check" size="h-4 w-4" class="text-success" />
                        {{ document.label }} <span class="truncate text-muted">· {{ document.name }}</span>
                    </li>
                </ul>
            </section>
        </div>

        <div v-if="application.missing.length" class="mt-6 flex gap-3 border-l-2 border-warning bg-card px-5 py-4" role="alert">
            <SiteIcon name="warning" class="mt-0.5 shrink-0 text-warning" />
            <div class="text-sm text-body">
                <p>Some answers or documents are still missing. Please complete them before signing:</p>
                <ul class="mt-2 space-y-1">
                    <li v-for="item in missingItems" :key="item.key">
                        <button type="button" class="cursor-pointer text-left font-medium text-accent hover:underline" @click="emit('go', item.step)">{{ item.label }}</button>
                    </li>
                </ul>
            </div>
        </div>
    </form>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import SiteIcon from '@/components/site/SiteIcon.vue';
import { countryName } from '../countries.js';
import { idTypes, legalForms, monthlyDeposits, optionLabel, sourcesOfFunds, stepTitles } from '../form.js';

const props = defineProps({ application: { type: Object, required: true } });
const emit = defineEmits(['saved', 'valid', 'go']);

const data = computed(() => props.application.data ?? {});
const yesNo = (value) => (value === 'yes' ? 'Yes' : value === 'no' ? 'No' : value);
const people = (list, describe) => (list ?? []).map(describe).join('; ');

/** Each saved step as label / value rows, in step order. */
const sections = computed(() => {
    const d = data.value;
    const all = {
        personal: [
            { label: 'Full legal name', value: d.personal?.full_name },
            { label: 'Date of birth', value: d.personal?.date_of_birth },
            { label: 'Nationality', value: countryName(d.personal?.nationality) },
            { label: 'Country of residence', value: countryName(d.personal?.country_of_residence) },
            { label: 'Mobile', value: d.personal?.mobile },
            { label: 'Occupation', value: d.personal?.occupation },
        ],
        company: [
            { label: 'Company name', value: d.company?.company_name },
            { label: 'Registration number', value: d.company?.registration_number },
            { label: 'Incorporated', value: [d.company?.incorporation_date, countryName(d.company?.country_of_incorporation)].filter(Boolean).join(', ') },
            { label: 'Legal form', value: optionLabel(legalForms, d.company?.legal_form) },
            { label: 'Business activity', value: d.company?.business_activity },
            { label: 'Phone', value: d.company?.phone },
            { label: 'Website', value: d.company?.website },
        ],
        address: [
            {
                label: 'Address',
                value: [d.address?.line1, d.address?.line2, `${d.address?.postal_code ?? ''} ${d.address?.city ?? ''}`.trim(), countryName(d.address?.country)].filter(Boolean).join(', '),
            },
        ],
        people: [
            { label: 'Representatives', value: people(d.people?.representatives, (person) => `${person.full_name} (${person.role})`) },
            { label: 'Beneficial owners', value: people(d.people?.owners, (owner) => `${owner.full_name} (${owner.ownership_percent}%)`) },
        ],
        documents: d.documents?.passport_number
            ? [
                  { label: 'Passport', value: [d.documents.passport_number, countryName(d.documents.passport_issuing_country)].filter(Boolean).join(' · ') },
                  { label: 'Passport valid until', value: d.documents.passport_expiry_date },
                  { label: 'National ID card', value: [d.documents.national_id_number, countryName(d.documents.national_id_issuing_country)].filter(Boolean).join(' · ') },
                  { label: 'National ID valid until', value: d.documents.national_id_expiry_date },
              ]
            : [
                  { label: 'ID document', value: [optionLabel(idTypes, d.documents?.id_type), d.documents?.id_number].filter(Boolean).join(' · ') },
                  { label: 'Issued by / valid until', value: [countryName(d.documents?.id_issuing_country), d.documents?.id_expiry_date].filter(Boolean).join(' · ') },
              ],
        declarations: [
            { label: 'Source of funds', value: optionLabel(sourcesOfFunds, d.declarations?.source_of_funds) },
            { label: 'Deposits per month', value: optionLabel(monthlyDeposits, d.declarations?.expected_monthly_deposits) },
            { label: 'Tax country', value: countryName(d.declarations?.tax_residence) },
            { label: 'Politically exposed', value: yesNo(d.declarations?.is_pep) },
        ],
    };

    return props.application.steps.filter((step) => all[step]).map((step) => ({ step, rows: all[step] }));
});

/** What is still missing, named for the customer, with the step that fixes it. */
const missingItems = computed(() =>
    props.application.missing.map((item) => {
        if (!item.startsWith('document:')) {
            return { key: item, step: item, label: `Complete: ${stepTitles[item] ?? item}` };
        }

        const type = item.slice('document:'.length);
        const label = props.application.required_documents.find((document) => document.type === type)?.label ?? type;

        return { key: item, step: 'documents', label: `Upload: ${label}` };
    }),
);

onMounted(() => emit('valid', props.application.missing.length === 0));
</script>
