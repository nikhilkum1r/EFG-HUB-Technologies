<template>
    <section class="mt-6 border border-line bg-card" aria-labelledby="passkeys-heading">
        <div class="border-b border-line px-5 py-4 sm:px-6">
            <h2 id="passkeys-heading" class="text-base font-medium text-heading">Passkeys</h2>
            <p class="mt-0.5 text-sm text-muted">
                Log in with your fingerprint, face or screen lock instead of your password. Your fingerprint or face never leaves your device.
            </p>
        </div>

        <LoadingBlock v-if="!passkeys" class="py-10" />

        <ul v-else-if="passkeys.length" class="divide-y divide-line">
            <li v-for="passkey in passkeys" :key="passkey.id" class="px-5 py-4 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="text-sm">
                        <p class="font-medium text-heading">{{ passkey.name }}</p>
                        <p class="mt-0.5 text-xs text-muted">
                            <template v-if="passkey.authenticator">{{ passkey.authenticator }} · </template>added {{ formatDate(passkey.created_at) }} ·
                            {{ passkey.last_used_at ? `last used ${formatDate(passkey.last_used_at)}` : 'not used yet' }}
                        </p>
                    </div>
                    <div class="flex gap-4 text-sm font-medium">
                        <button type="button" class="cursor-pointer text-accent hover:underline" @click="open('rename', passkey)">Rename</button>
                        <button type="button" class="cursor-pointer text-danger hover:underline" @click="open('remove', passkey)">Remove</button>
                    </div>
                </div>

                <form v-if="editing?.id === passkey.id" class="mt-3 flex flex-wrap items-end gap-3" @submit.prevent="save">
                    <label class="min-w-48 flex-1 text-sm text-heading">
                        {{ editing.action === 'rename' ? 'New name' : 'Your password, to remove this passkey' }}
                        <input
                            v-model="editing.value"
                            :type="editing.action === 'rename' ? 'text' : 'password'"
                            :autocomplete="editing.action === 'rename' ? 'off' : 'current-password'"
                            maxlength="100"
                            required
                            :class="fieldClass"
                        />
                    </label>
                    <button type="submit" :disabled="busy" :class="buttonClass">{{ editing.action === 'rename' ? 'Save' : 'Remove passkey' }}</button>
                    <button type="button" class="cursor-pointer py-2 text-sm text-muted hover:text-heading" @click="editing = null">Cancel</button>
                </form>
            </li>
        </ul>

        <p v-else class="px-5 py-4 text-sm text-muted sm:px-6">You have no passkey yet.</p>

        <form v-if="supported" class="grid gap-3 border-t border-line px-5 py-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end sm:px-6" @submit.prevent="add">
            <label class="text-sm text-heading">
                Name for this device
                <input v-model="form.name" type="text" maxlength="100" required placeholder="My phone" :class="fieldClass" />
            </label>
            <label class="text-sm text-heading">
                Your password
                <input v-model="form.password" type="password" autocomplete="current-password" required :class="fieldClass" />
            </label>
            <button type="submit" :disabled="busy" :class="buttonClass">Add passkey</button>
        </form>
        <p v-else class="border-t border-line px-5 py-4 text-sm text-muted sm:px-6">This browser does not support passkeys.</p>

        <p v-if="message" class="border-t border-line px-5 py-3 text-sm sm:px-6" :class="failed ? 'text-danger' : 'text-body'" role="status">{{ message }}</p>
    </section>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { Passkeys, UserCancelledError } from '@laravel/passkeys';
import LoadingBlock from '@/components/site/LoadingBlock.vue';
import AuthService from '@/services/auth.js';

/** Add, rename and remove passkeys. Adding and removing ask for the password first. */
const passkeys = ref(null);
const editing = ref(null);
const form = reactive({ name: '', password: '' });
const busy = ref(false);
const message = ref('');
const failed = ref(false);
const supported = Passkeys.isSupported();

const fieldClass =
    'mt-1.5 block w-full rounded-sm border border-line-strong bg-field px-3 py-2 text-sm text-body focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30';
const buttonClass =
    'cursor-pointer rounded-sm border border-line-strong px-4 py-2 text-sm font-semibold text-heading hover:bg-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-50';

function open(action, passkey) {
    message.value = '';
    editing.value = { action, id: passkey.id, value: action === 'rename' ? passkey.name : '' };
}

async function load() {
    passkeys.value = (await AuthService.passkeys()).data.data;
}

/** Runs one change, shows what happened and reads the list again. */
async function attempt(change, done) {
    busy.value = true;
    message.value = '';
    failed.value = false;

    try {
        await change();
        await load();
        message.value = done;

        return true;
    } catch (failure) {
        if (!(failure instanceof UserCancelledError)) {
            failed.value = true;
            message.value = failure.response?.data?.errors?.password?.[0] ?? failure.response?.data?.message ?? failure.message;
        }

        return false;
    } finally {
        busy.value = false;
    }
}

async function add() {
    const added = await attempt(async () => {
        await AuthService.confirmPassword(form.password);
        await Passkeys.register({ name: form.name });
    }, 'Passkey added. We have emailed you a notice.');

    form.password = '';

    if (added) {
        form.name = '';
    }
}

async function save() {
    const { action, id, value } = editing.value;
    const saved = await attempt(
        async () => {
            if (action === 'rename') {
                await AuthService.renamePasskey(id, value);

                return;
            }

            await AuthService.confirmPassword(value);
            await AuthService.removePasskey(id);
        },
        action === 'rename' ? 'Passkey renamed.' : 'Passkey removed. It can no longer log in.',
    );

    if (saved) {
        editing.value = null;
    }
}

const formatDate = (iso) => new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });

onMounted(() => attempt(async () => {}, ''));
</script>
