<!-- A navy side menu on wide screens; on phones and tablets a navy top bar with a sideways-scrolling row. -->
<template>
    <div class="bg-nav text-nav-text lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0 lg:flex-col lg:overflow-y-auto">
        <div class="flex h-16 shrink-0 items-center justify-between gap-3 px-4 sm:px-6 lg:px-5">
            <RouterLink :to="{ name: 'home' }" class="flex min-w-0 items-center gap-3 rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-on-accent">
                <img v-if="site.logoUrl" :src="site.logoUrl" alt="" class="h-9 w-auto rounded-md bg-card p-1" />
                <span class="truncate text-base font-semibold whitespace-nowrap text-on-accent lg:text-[15px]">{{ site.siteName }}</span>
            </RouterLink>
            <div class="flex shrink-0 items-center gap-4 text-sm lg:hidden">
                <RouterLink :to="{ name: 'contact' }" class="hover:text-on-accent">Help</RouterLink>
                <button type="button" class="cursor-pointer rounded-md border border-nav-line px-3 py-1.5 hover:text-on-accent" @click="emit('logout')">Log out</button>
            </div>
        </div>

        <nav ref="nav" aria-label="Customer area" class="relative flex overflow-x-auto border-t border-nav-line px-2 pb-2 text-sm sm:px-4 lg:flex-col lg:gap-4 lg:overflow-visible lg:border-t-0 lg:px-3 lg:pb-0">
            <ul v-for="(group, index) in groups" :key="group.title" :aria-label="group.title" class="flex gap-1 pt-2 lg:flex-col" :class="{ 'lg:border-t lg:border-nav-line lg:pt-4': index > 0 }">
                <li v-for="link in group.links" :key="link.name" class="shrink-0">
                    <RouterLink
                        :to="{ name: link.name }"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-on-accent focus-visible:ring-inset"
                        :class="route.name === link.name ? 'bg-cta font-medium text-on-accent' : 'hover:bg-on-accent/10 hover:text-on-accent'"
                        :aria-current="route.name === link.name ? 'page' : undefined"
                    >
                        <SiteIcon :name="link.icon" />
                        {{ link.label }}
                        <span
                            v-if="link.name === 'account-notifications' && notifications.unread"
                            class="rounded-full px-1.5 text-xs font-medium lg:ml-auto"
                            :class="route.name === link.name ? 'bg-on-accent text-cta' : 'bg-cta text-on-accent'"
                        >
                            {{ notifications.unread }}<span class="sr-only"> unread</span>
                        </span>
                    </RouterLink>
                </li>
            </ul>
        </nav>

        <div class="mt-auto hidden border-t border-nav-line p-3 lg:block">
            <button type="button" class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm hover:bg-on-accent/10 hover:text-on-accent" @click="emit('logout')">
                <SiteIcon name="logout" />
                Log out
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import SiteIcon from '@/components/site/SiteIcon.vue';
import { useApplicationStore } from '@/stores/applicationStore.js';
import { useNotificationStore } from '@/stores/notificationStore.js';
import { useSiteStore } from '@/stores/siteStore.js';

const emit = defineEmits(['logout']);
const route = useRoute();
const site = useSiteStore();
const application = useApplicationStore();
const notifications = useNotificationStore();

// Money pages only appear once there is an account to show.
const groups = computed(() => [
    {
        title: 'Banking',
        links: [
            { name: 'account', label: 'Overview', icon: 'home' },
            ...(application.application?.account
                ? [
                      { name: 'account-transactions', label: 'Transactions', icon: 'transfer' },
                      { name: 'account-statements', label: 'Statements', icon: 'document' },
                      { name: 'account-deposit', label: 'Deposit', icon: 'plus-circle' },
                  ]
                : []),
        ],
    },
    {
        title: 'Your settings',
        links: [
            { name: 'account-notifications', label: 'Notifications', icon: 'bell' },
            { name: 'account-profile', label: 'Profile', icon: 'user' },
            { name: 'account-security', label: 'Security', icon: 'shield' },
        ],
    },
]);

const nav = ref(null);

// On a phone the menu scrolls sideways: keep the current page's tab in view.
const showCurrent = () => nav.value?.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest', inline: 'center' });

watch(() => route.name, showCurrent, { flush: 'post' });
onMounted(() => {
    showCurrent();
    application.load();
    notifications.load().catch(() => {});
});
</script>
