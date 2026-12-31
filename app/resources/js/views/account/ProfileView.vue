<template>
    <div class="w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <h1 class="mb-6 text-2xl font-semibold tracking-tight text-heading">Profile</h1>

        <LoadingBlock v-if="!profile" class="py-16" />

        <template v-else>
            <section class="border border-line bg-card" aria-labelledby="identity-heading">
                <h2 id="identity-heading" class="border-b border-line px-5 py-4 text-base font-medium text-heading sm:px-6">Who you are</h2>
                <dl class="grid gap-4 px-5 py-4 text-sm sm:grid-cols-3 sm:px-6">
                    <div>
                        <dt class="text-xs text-muted">Name</dt>
                        <dd class="mt-0.5 text-heading">{{ profile.name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Email</dt>
                        <dd class="mt-0.5 break-all text-heading">{{ profile.email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Customer number</dt>
                        <dd class="mt-0.5 font-mono text-heading">{{ profile.customer_number ?? '—' }}</dd>
                    </div>
                </dl>
                <p class="border-t border-line px-5 py-3 text-xs text-muted sm:px-6">
                    To change your name or email, <RouterLink :to="{ name: 'contact' }" class="text-accent hover:underline">contact us</RouterLink>.
                </p>
            </section>

            <div class="mt-6 grid items-start gap-6 xl:grid-cols-2">
            <form class="border border-line bg-card px-5 py-5 sm:px-6" novalidate @submit.prevent="saveDetails">
                <h2 class="mb-4 text-base font-medium text-heading">Contact details</h2>
                <div class="grid gap-x-4 sm:grid-cols-2">
                    <Input v-model="details.phone" title="Phone" field="phone" input-id="profile-phone" type="tel" autocomplete="tel" col="sm:col-span-2" req />
                    <Input v-model="details.line1" title="Address" field="line1" input-id="profile-line1" autocomplete="address-line1" col="sm:col-span-2" req />
                    <Input v-model="details.line2" title="Address line 2" field="line2" input-id="profile-line2" autocomplete="address-line2" col="sm:col-span-2" />
                    <Input v-model="details.city" title="City" field="city" input-id="profile-city" autocomplete="address-level2" req />
                    <Input v-model="details.postal_code" title="Postal code" field="postal_code" input-id="profile-postal" autocomplete="postal-code" req />
                    <CountrySelect v-model="details.country" title="Country" field="country" input-id="profile-country" col="sm:col-span-2" req />
                </div>
                <button type="submit" :class="submitClass" :disabled="busy === 'details'">Save details</button>
            </form>

            <form class="border border-line bg-card px-5 py-5 sm:px-6" novalidate @submit.prevent="savePassword">
                <h2 class="text-base font-medium text-heading">Change password</h2>
                <p class="mt-0.5 mb-4 text-sm text-muted">At least 10 characters with upper and lower case letters, a number and a symbol. Your other logins are ended.</p>
                <PasswordInput v-model="passwords.current_password" title="Current password" field="current_password" input-id="profile-current-password" req />
                <PasswordInput v-model="passwords.password" title="New password" field="password" input-id="profile-password" autocomplete="new-password" req />
                <PasswordInput v-model="passwords.password_confirmation" title="Repeat new password" field="password_confirmation" input-id="profile-password-repeat" autocomplete="new-password" req />
                <button type="submit" :class="submitClass" :disabled="busy === 'password'">Change password</button>
            </form>
            </div>

            <p class="mt-6 text-sm text-muted">
                Passkeys and the devices you are logged in on are under
                <RouterLink :to="{ name: 'account-security' }" class="font-medium text-accent hover:underline">Security settings</RouterLink>.
            </p>
        </template>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import LoadingBlock from '@/components/site/LoadingBlock.vue';
import AccountService from '@/services/account.js';
import { useValidationStore } from '@/stores/validationStore.js';

/** /account/profile — contact details and password. */
const validation = useValidationStore();
const profile = ref(null);
const details = reactive({ phone: '', line1: '', line2: '', city: '', postal_code: '', country: '' });
const passwords = reactive({ current_password: '', password: '', password_confirmation: '' });
const busy = ref('');
const submitClass =
    'cursor-pointer rounded-sm bg-cta px-5 py-2.5 text-sm font-semibold text-on-accent hover:bg-cta-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-50';

function fill(data) {
    profile.value = data;
    Object.keys(details).forEach((field) => (details[field] = data[field] ?? ''));
}

async function submit(form, request, done) {
    busy.value = form;
    validation.clear();

    try {
        const response = await request();
        done(response);
        window.$toast(response.data.message, 'success');
    } catch (failure) {
        validation.setErrors(failure.response?.data?.errors);
        window.$toast(failure.response?.data?.message ?? 'Something went wrong. Please try again.', 'error');
    } finally {
        busy.value = '';
    }
}

const saveDetails = () => submit('details', () => AccountService.saveProfile(details), (response) => fill(response.data.data));

const savePassword = () =>
    submit('password', () => AccountService.changePassword(passwords), () => Object.keys(passwords).forEach((field) => (passwords[field] = '')));

onMounted(async () => {
    validation.clear();
    fill((await AccountService.profile()).data.data);
});
onBeforeUnmount(() => validation.clear());
</script>
