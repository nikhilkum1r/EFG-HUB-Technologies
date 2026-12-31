<template>
    <div class="w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <h1 class="text-2xl font-semibold tracking-tight text-heading">Security settings</h1>

        <div class="grid items-start gap-x-6 xl:grid-cols-2">
        <div class="min-w-0"><PasskeySettings /></div>

        <section class="mt-6 border border-line bg-card" aria-labelledby="sessions-heading">
            <div class="border-b border-line px-5 py-4 sm:px-6">
                <h2 id="sessions-heading" class="text-base font-medium text-heading">Where you are logged in</h2>
                <p class="mt-0.5 text-sm text-muted">If you do not recognise one, log it out and change your password.</p>
            </div>

            <LoadingBlock v-if="!sessions" class="py-10" />

            <ul v-else class="divide-y divide-line">
                <li v-for="session in sessions" :key="session.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
                    <div class="text-sm">
                        <p class="font-medium text-heading">
                            {{ session.device }}
                            <span v-if="session.current" class="ml-2 text-xs font-medium text-success">This device</span>
                        </p>
                        <p class="mt-0.5 text-xs text-muted">{{ session.ip_address ?? 'Unknown address' }} · last active {{ formatDate(session.last_activity) }}</p>
                    </div>
                    <button
                        v-if="!session.current"
                        type="button"
                        :disabled="busy"
                        class="cursor-pointer rounded-sm border border-line-strong px-3 py-1.5 text-sm font-medium text-heading hover:bg-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-50"
                        @click="run(() => AuthService.endSession(session.id))"
                    >
                        Log out
                    </button>
                </li>
            </ul>

            <div v-if="sessions?.some((session) => !session.current)" class="border-t border-line px-5 py-4 sm:px-6">
                <button
                    type="button"
                    :disabled="busy"
                    class="cursor-pointer text-sm font-medium text-accent hover:underline disabled:opacity-50"
                    @click="run(() => AuthService.endOtherSessions())"
                >
                    Log out all other sessions
                </button>
            </div>

            <p v-if="message" class="border-t border-line px-5 py-3 text-sm text-body sm:px-6" role="status">{{ message }}</p>
        </section>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import LoadingBlock from '@/components/site/LoadingBlock.vue';
import PasskeySettings from '@/components/account/PasskeySettings.vue';
import AuthService from '@/services/auth.js';

/** /account/security — the customer's passkeys and active sessions. */
const sessions = ref(null);
const busy = ref(false);
const message = ref('');

async function run(request) {
    busy.value = true;
    message.value = '';

    try {
        const response = await request();
        sessions.value = response.data.data;
        message.value = response.data.message;
    } catch (failure) {
        message.value = failure.response?.data?.message || 'That did not work. Please reload the page and try again.';
    } finally {
        busy.value = false;
    }
}

const formatDate = (iso) => new Date(iso).toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

onMounted(() => run(AuthService.sessions));
</script>
