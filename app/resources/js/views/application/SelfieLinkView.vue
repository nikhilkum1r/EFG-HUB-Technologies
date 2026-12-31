<template>
    <div class="flex flex-1 justify-center bg-card px-4 py-10 sm:py-16">
        <div class="w-full max-w-md">
            <LoadingBlock v-if="state === 'checking'" class="py-16" />

            <template v-else-if="state === 'ready'">
                <h1 class="text-3xl font-light tracking-tight text-heading">Take your selfie</h1>
                <p class="mt-2 text-sm text-muted">
                    Use the camera of this phone. Face the camera in good light, without sunglasses or a hat. Photos from your gallery are not accepted.
                </p>
                <p v-if="error" class="mt-4 text-sm text-danger" role="alert">{{ error }}</p>
                <button
                    type="button"
                    :disabled="sending"
                    class="mt-6 inline-flex w-full cursor-pointer items-center justify-center gap-2 bg-accent px-5 py-3 text-sm font-semibold text-on-accent hover:bg-accent-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="cameraOpen = true"
                >
                    <SiteIcon name="camera" size="h-4 w-4" />
                    {{ sending ? 'Sending…' : 'Open the camera' }}
                </button>
            </template>

            <div v-else-if="state === 'done'" class="text-center" role="status">
                <SiteIcon name="check" size="h-10 w-10" class="mx-auto text-success" />
                <h1 class="mt-4 text-2xl font-light text-heading">Your selfie is saved</h1>
                <p class="mt-2 text-sm text-muted">You can close this page and go back to your computer to continue.</p>
            </div>

            <div v-else role="alert">
                <h1 class="text-2xl font-light text-heading">This link does not work</h1>
                <p class="mt-2 text-sm text-muted">{{ error }}</p>
            </div>

            <SelfieCamera v-if="cameraOpen" @captured="send" @close="cameraOpen = false" />
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import LoadingBlock from '@/components/site/LoadingBlock.vue';
import SiteIcon from '@/components/site/SiteIcon.vue';
import SelfieCamera from '@/components/application/SelfieCamera.vue';
import { prefetchFaceGuide } from '@/components/application/faceGuideFiles.js';
import ApplicationService from '@/services/application.js';

/**
 * /selfie/:token — opened on the phone from the emailed link (no login). The link is checked,
 * the selfie is taken live and sent once; the computer picks it up by itself.
 */
const route = useRoute();
const token = route.params.token;
const state = ref('checking');
const error = ref('');
const cameraOpen = ref(false);
const sending = ref(false);

function messageOf(failure) {
    const errors = failure.response?.data?.errors;

    return errors?.file?.[0] ?? errors?.captured_live?.[0] ?? failure.response?.data?.message ?? 'Something went wrong. Please try again.';
}

async function send(file) {
    sending.value = true;
    error.value = '';

    try {
        await ApplicationService.uploadSelfieThroughLink(token, file);
        state.value = 'done';
    } catch (failure) {
        error.value = messageOf(failure);
        state.value = failure.response?.status === 410 ? 'invalid' : 'ready';
    } finally {
        sending.value = false;
    }
}

onMounted(async () => {
    try {
        await ApplicationService.selfieLinkStatus(token);
        state.value = 'ready';
        prefetchFaceGuide();
    } catch (failure) {
        error.value = messageOf(failure);
        state.value = 'invalid';
    }
});
</script>
