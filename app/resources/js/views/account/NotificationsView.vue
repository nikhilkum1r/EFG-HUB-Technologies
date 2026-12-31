<template>
    <div class="w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <h1 class="text-2xl font-semibold tracking-tight text-heading">Notifications</h1>
        <p class="mt-1 text-sm text-muted">News about your application, your money and your security.</p>

        <LoadingBlock v-if="!store.items" class="py-16" />

        <template v-else>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex rounded-md border border-line bg-card p-1" role="group" aria-label="Show">
                    <button
                        v-for="tab in tabs"
                        :key="tab.value"
                        type="button"
                        class="cursor-pointer rounded-sm px-3 py-1.5 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                        :class="filter === tab.value ? 'bg-brand font-medium text-on-accent' : 'text-muted hover:text-heading'"
                        :aria-pressed="filter === tab.value"
                        @click="filter = tab.value"
                    >
                        {{ tab.label }}
                    </button>
                </div>
                <button v-if="store.unread" type="button" class="inline-flex cursor-pointer items-center gap-1.5 text-sm font-medium text-accent hover:underline" @click="store.markRead()">
                    <SiteIcon name="check" size="h-4 w-4" />
                    Mark all as read
                </button>
            </div>

            <section v-for="day in days" :key="day.label" class="mt-6">
                <h2 class="mb-2 text-xs font-medium tracking-wider text-faint uppercase">{{ day.label }}</h2>
                <ul class="divide-y divide-line overflow-hidden rounded-md border border-line bg-card">
                    <li v-for="item in day.items" :key="item.id">
                        <button
                            type="button"
                            class="flex w-full cursor-pointer items-start gap-4 px-4 py-4 text-left hover:bg-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-inset sm:px-5"
                            @click="open(item)"
                        >
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" :class="tones[item.tone].class" aria-hidden="true">
                                <SiteIcon :name="tones[item.tone].icon" size="h-5 w-5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm" :class="item.read ? 'text-body' : 'font-semibold text-heading'">
                                    {{ item.title }}<span v-if="!item.read" class="sr-only"> (unread)</span>
                                </span>
                                <span class="mt-0.5 block text-sm break-words text-muted">{{ item.body }}</span>
                            </span>
                            <span class="flex shrink-0 flex-col items-end gap-2">
                                <span class="text-xs text-faint">{{ formatTime(item.created_at) }}</span>
                                <span v-if="!item.read" class="h-2 w-2 rounded-full bg-accent" aria-hidden="true"></span>
                            </span>
                        </button>
                    </li>
                </ul>
            </section>

            <div v-if="!days.length" class="mt-6 flex flex-col items-center rounded-md border border-line bg-card px-6 py-12 text-center">
                <SiteIcon name="bell" size="h-8 w-8" class="text-faint" />
                <p class="mt-3 text-sm text-muted">{{ filter === 'unread' ? 'You have read everything.' : 'You have no notifications yet.' }}</p>
            </div>
        </template>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import LoadingBlock from '@/components/site/LoadingBlock.vue';
import SiteIcon from '@/components/site/SiteIcon.vue';
import { formatDay } from '@/helpers/format-date.js';
import { useNotificationStore } from '@/stores/notificationStore.js';

/** /account/notifications — the notification centre, newest first, grouped by day. */
const store = useNotificationStore();
const router = useRouter();
const filter = ref('all');

const tones = {
    success: { icon: 'check', class: 'bg-success/10 text-success' },
    warning: { icon: 'warning', class: 'bg-warning/10 text-warning' },
    danger: { icon: 'close', class: 'bg-danger/10 text-danger' },
    info: { icon: 'bell', class: 'bg-info/10 text-info' },
};
const tabs = computed(() => [
    { value: 'all', label: 'All' },
    { value: 'unread', label: store.unread ? `Unread (${store.unread})` : 'Unread' },
]);

const days = computed(() => {
    const today = new Date();
    const yesterday = new Date(today.getFullYear(), today.getMonth(), today.getDate() - 1);
    const names = { [today.toDateString()]: 'Today', [yesterday.toDateString()]: 'Yesterday' };
    const groups = [];

    for (const item of store.items.filter((entry) => filter.value === 'all' || !entry.read)) {
        const label = names[new Date(item.created_at).toDateString()] ?? formatDay(item.created_at);

        if (groups.at(-1)?.label !== label) {
            groups.push({ label, items: [] });
        }

        groups.at(-1).items.push(item);
    }

    return groups;
});

const formatTime = (iso) => new Date(iso).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });

async function open(item) {
    if (!item.read) {
        await store.markRead(item.id);
    }

    router.push({ name: item.link });
}

onMounted(() => store.load());
</script>
