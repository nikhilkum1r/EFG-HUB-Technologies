<template>
    <div class="flex min-h-screen flex-col bg-section text-body" :class="{ 'customer-area lg:flex-row': showAccountMenu }">
        <a
            href="#main"
            class="sr-only z-50 bg-brand px-4 py-2 text-sm font-semibold text-on-accent focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:outline-none focus:ring-2 focus:ring-accent"
        >
            Skip to content
        </a>

        <!-- The customer area has its own side menu; it carries the brand, Help and Log out on phones. -->
        <AccountNav v-if="showAccountMenu" @logout="logout" />

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-b border-line bg-card" :class="{ 'hidden lg:block': showAccountMenu }">
                <div class="mx-auto flex h-16 items-center justify-between gap-4 px-4 sm:px-6" :class="showAccountMenu ? 'lg:px-8' : 'max-w-6xl'">
                    <div class="flex min-w-0 items-center gap-4">
                        <template v-if="!showAccountMenu">
                            <RouterLink
                                :to="{ name: 'home' }"
                                class="flex shrink-0 items-center gap-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                            >
                                <img v-if="site.logoUrl" :src="site.logoUrl" alt="" class="h-8 w-auto" />
                                <span :class="site.logoUrl ? 'sr-only sm:not-sr-only' : ''" class="text-base font-semibold text-heading">{{ site.siteName }}</span>
                            </RouterLink>
                            <span v-if="route.meta.frameLabel" class="hidden h-6 border-l border-line sm:block" aria-hidden="true"></span>
                        </template>
                        <span v-if="route.meta.frameLabel" class="hidden items-center gap-1.5 text-sm text-muted sm:flex">
                            <SiteIcon name="lock" size="h-4 w-4" />
                            {{ route.meta.frameLabel }}
                        </span>
                    </div>

                    <div class="flex items-center gap-5 text-sm">
                        <RouterLink :to="{ name: 'contact' }" class="inline-flex items-center gap-1.5 text-heading hover:text-accent">
                            <SiteIcon name="question" size="h-4 w-4" />
                            Help
                        </RouterLink>
                        <RouterLink v-if="auth.authenticated && !showAccountMenu" :to="{ name: 'account-security' }" class="inline-flex items-center gap-1.5 text-heading hover:text-accent">
                            <SiteIcon name="shield" size="h-4 w-4" />
                            <span class="sr-only sm:not-sr-only">Security settings</span>
                        </RouterLink>
                        <div v-if="auth.authenticated" class="hidden items-center gap-3 border-l border-line pl-5 md:flex">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-semibold text-on-accent" aria-hidden="true">
                                {{ initials }}
                            </span>
                            <div class="leading-tight">
                                <p class="font-medium text-heading">{{ auth.user?.name }}</p>
                                <p class="text-xs text-muted">Customer no. {{ auth.user?.customer_number ?? '—' }}</p>
                            </div>
                        </div>
                        <button
                            v-if="auth.authenticated && !showAccountMenu"
                            type="button"
                            class="cursor-pointer rounded-sm border border-line-strong px-3 py-1.5 font-medium text-heading hover:bg-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                            @click="logout"
                        >
                            Log out
                        </button>
                        <RouterLink v-else-if="!auth.authenticated && route.meta.frameLabel !== 'Login'" :to="{ name: 'login' }" class="text-muted hover:text-heading">Log in</RouterLink>
                    </div>
                </div>
            </header>

            <main id="main" tabindex="-1" class="flex min-w-0 flex-1 flex-col focus:outline-none">
                <div class="flex flex-1 flex-col">
                    <slot />
                </div>
            </main>

            <footer class="border-t border-line bg-card">
                <div class="mx-auto flex flex-wrap items-center justify-between gap-3 px-4 py-4 text-xs text-muted sm:px-6" :class="showAccountMenu ? 'lg:px-8' : 'max-w-6xl'">
                    <p>&copy; {{ year }} {{ site.siteName }}</p>
                    <nav aria-label="Legal" class="flex flex-wrap gap-x-5 gap-y-1">
                        <RouterLink :to="{ name: 'security' }" class="hover:text-accent">Security</RouterLink>
                        <RouterLink :to="{ name: 'privacy' }" class="hover:text-accent">Privacy policy</RouterLink>
                        <RouterLink :to="{ name: 'terms' }" class="hover:text-accent">Terms and conditions</RouterLink>
                    </nav>
                </div>
            </footer>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import SiteIcon from '@/components/site/SiteIcon.vue';
import AccountNav from '@/components/account/AccountNav.vue';
import AuthService from '@/services/auth.js';
import { useAuthStore } from '@/stores/authStore.js';
import { useApplicationStore } from '@/stores/applicationStore.js';
import { useSiteStore } from '@/stores/siteStore.js';
import { useNotificationStore } from '@/stores/notificationStore.js';

const route = useRoute();
const router = useRouter();
const site = useSiteStore();
const auth = useAuthStore();
const applicationStore = useApplicationStore();
const year = new Date().getFullYear();
const showAccountMenu = computed(() => auth.authenticated && route.meta.frameLabel === 'Customer area');
const initials = computed(() =>
    (auth.user?.name ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .map((word) => word[0].toUpperCase())
        .filter((_, index, letters) => index === 0 || index === letters.length - 1)
        .join(''),
);

async function logout() {
    await AuthService.logout();
    auth.clear();
    useNotificationStore().clear();
    applicationStore.clear();
    router.push({ name: 'home' });
}

onMounted(() => {
    site.load();

    if (!auth.checked) {
        auth.fetchUser();
    }
});
</script>
