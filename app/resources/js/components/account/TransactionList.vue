<template>
    <ul v-if="rows.length" class="divide-y divide-line">
        <li v-for="row in rows" :key="`${row.status}-${row.reference}`" class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1 px-5 py-3 text-sm sm:px-6">
            <div class="min-w-0">
                <p class="text-heading">{{ row.description }}</p>
                <p class="mt-0.5 text-xs text-muted">
                    {{ row.type }} · {{ formatDay(row.date) }} · <span class="font-mono break-all">{{ row.reference }}</span>
                </p>
            </div>
            <div class="ml-auto text-right">
                <p class="font-medium whitespace-nowrap" :class="row.direction === 'credit' ? 'text-success' : 'text-heading'">
                    {{ row.direction === 'credit' ? '+' : '−' }} {{ currency }} {{ row.amount }}
                </p>
                <span class="mt-0.5 inline-flex items-center gap-1.5 text-xs" :class="badges[row.status].text">
                    <span class="h-1.5 w-1.5 rounded-full" :class="badges[row.status].dot" aria-hidden="true"></span>
                    {{ badges[row.status].label }}
                </span>
            </div>
        </li>
    </ul>
    <p v-else class="px-5 py-4 text-sm text-muted sm:px-6">{{ empty }}</p>
</template>

<script setup>
import { formatDay } from '@/helpers/format-date.js';

defineProps({
    rows: { type: Array, required: true },
    currency: { type: String, default: '' },
    empty: { type: String, default: 'Nothing here yet.' },
});

const badges = {
    confirmed: { label: 'Confirmed', text: 'text-success', dot: 'bg-success' },
    pending: { label: 'Pending', text: 'text-warning', dot: 'bg-warning' },
    reversed: { label: 'Reversed', text: 'text-danger', dot: 'bg-danger' },
};
</script>
