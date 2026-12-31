<template>
    <div :class="['border bg-card px-4 py-4 sm:px-5', missing ? 'border-danger' : 'border-line']">
        <div class="flex flex-wrap items-start gap-4">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden border border-line bg-section">
                <img v-if="previewUrl" :src="previewUrl" alt="" class="h-full w-full object-cover" />
                <SiteIcon v-else :name="document ? 'document' : type === 'selfie' ? 'user' : 'upload'" size="h-6 w-6" class="text-faint" />
            </div>

            <div class="min-w-0 flex-1 basis-48">
                <p class="text-sm font-medium text-heading">
                    {{ label }}
                    <span v-if="optional" class="font-normal text-muted">(optional)</span>
                    <template v-else><span class="text-danger" aria-hidden="true"> *</span><span class="sr-only"> (required)</span></template>
                </p>
                <p v-if="hint" class="mt-0.5 text-xs text-muted">{{ hint }}</p>
                <p v-if="document?.rejection_reason" class="mt-2 text-xs text-danger">Please upload this again: {{ document.rejection_reason }}</p>
                <p v-if="locked" class="mt-2 text-xs font-medium text-success">Accepted by our team</p>
                <p v-if="document" class="mt-2 flex items-center gap-1.5 text-xs" :class="document.rejection_reason ? 'text-muted' : 'text-success'">
                    <SiteIcon name="check" size="h-4 w-4" />
                    <span class="truncate">{{ document.name }} · {{ formatSize(document.size) }}</span>
                </p>
                <div
                    v-if="progress !== null"
                    class="mt-2 h-1.5 w-full bg-line"
                    role="progressbar"
                    :aria-valuenow="progress"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <div class="h-1.5 bg-accent transition-all" :style="{ width: `${progress}%` }"></div>
                </div>
                <p v-if="linkSentTo && !document" class="mt-2 text-xs text-body" role="status">
                    We emailed a link to {{ linkSentTo }}. Open it on your phone and take the selfie. This page updates by itself when it arrives (link valid
                    for 30 minutes).
                </p>
                <p v-if="error" class="mt-2 text-xs text-danger" role="alert">{{ error }}</p>
            </div>

            <div v-if="!locked" class="flex w-full flex-wrap gap-2 sm:w-auto">
                <button
                    v-if="type === 'selfie'"
                    type="button"
                    class="inline-flex flex-1 cursor-pointer items-center justify-center gap-2 border border-line-strong px-3 py-2 text-sm font-medium text-heading hover:bg-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-accent sm:flex-none"
                    @click="cameraOpen = true"
                >
                    <SiteIcon name="camera" size="h-4 w-4" />
                    {{ document ? 'Retake selfie' : 'Take selfie' }}
                </button>
                <button
                    v-if="type === 'selfie'"
                    type="button"
                    :disabled="linkSending"
                    class="hidden cursor-pointer items-center justify-center gap-2 border border-line-strong px-3 py-2 text-sm font-medium text-heading hover:bg-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-50 md:inline-flex"
                    @click="sendLink"
                >
                    <SiteIcon name="envelope" size="h-4 w-4" />
                    {{ linkSending ? 'Sending…' : linkSentTo ? 'Send the link again' : 'Use my phone' }}
                </button>
                <template v-else>
                    <label
                        class="inline-flex flex-1 cursor-pointer items-center justify-center gap-2 border border-line-strong px-3 py-2 text-sm font-medium text-heading hover:bg-chip focus-within:ring-2 focus-within:ring-accent sm:flex-none md:hidden"
                    >
                        <SiteIcon name="camera" size="h-4 w-4" />
                        {{ document ? 'Retake' : 'Take photo' }}
                        <input type="file" class="sr-only" accept="image/jpeg,image/png" capture="environment" @change="pick" />
                    </label>
                    <label
                        class="inline-flex flex-1 cursor-pointer items-center justify-center gap-2 border border-line-strong px-3 py-2 text-sm font-medium text-heading hover:bg-chip focus-within:ring-2 focus-within:ring-accent sm:flex-none"
                    >
                        <SiteIcon name="upload" size="h-4 w-4" />
                        {{ document ? 'Replace' : 'Upload file' }}
                        <input type="file" class="sr-only" accept="image/jpeg,image/png,application/pdf" @change="pick" />
                    </label>
                </template>
                <button
                    v-if="document && removable"
                    type="button"
                    class="inline-flex cursor-pointer items-center justify-center border border-line-strong px-3 py-2 text-muted hover:bg-chip hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                    :aria-label="`Remove ${label}`"
                    @click="remove"
                >
                    <SiteIcon name="trash" size="h-4 w-4" />
                </button>
            </div>
        </div>

        <SelfieCamera v-if="cameraOpen" @captured="send($event, true)" @close="cameraOpen = false" />
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import SelfieCamera from '@/components/application/SelfieCamera.vue';
import SiteIcon from '@/components/site/SiteIcon.vue';
import api from '@/services/api.js';
import ApplicationService from '@/services/application.js';

/**
 * One KYC upload: camera on phones, file picker everywhere (the selfie is taken live with the camera, no file picker),
 * a preview of the stored file, upload progress, replace and remove.
 */
const props = defineProps({
    applicationId: { type: Number, required: true },
    type: { type: String, required: true },
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    document: { type: Object, default: null },
    optional: { type: Boolean, default: false },
    removable: { type: Boolean, default: true },
    missing: { type: Boolean, default: false },
});

const emit = defineEmits(['updated']);

/** Staff accepted this file: it can no longer be changed. */
const locked = computed(() => props.document?.status === 'accepted');

const MAX_BYTES = 10 * 1024 * 1024;
const progress = ref(null);
const error = ref('');
const previewUrl = ref(null);
const cameraOpen = ref(false);
const linkSending = ref(false);
const linkSentTo = ref('');
let poller = null;

const formatSize = (bytes) => (bytes > 1024 * 1024 ? `${(bytes / 1024 / 1024).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`);

/** The stored file is private: fetch it with the session and show it from a local blob URL. */
async function loadPreview() {
    revokePreview();

    if (!props.document || !props.document.mime?.startsWith('image/')) {
        return;
    }

    try {
        const response = await api.get(ApplicationService.documentUrl(props.applicationId, props.document.id), { responseType: 'blob' });
        previewUrl.value = URL.createObjectURL(response.data);
    } catch {
        previewUrl.value = null;
    }
}

function revokePreview() {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
}

function pick(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (file) {
        send(file, false);
    }
}

/** No message from our API: the web server or the connection refused it. */
function failureText(failure) {
    if (failure.response?.status === 413) {
        return 'This file is too large for the server. Please choose a smaller file (under 10 MB).';
    }

    if (!failure.response) {
        return 'The connection was lost. Check your internet and try again.';
    }

    return 'The upload did not work. Please try again.';
}

async function send(file, capturedLive) {
    error.value = '';

    if (file.size > MAX_BYTES) {
        error.value = 'This file is larger than 10 MB. Please choose a smaller one.';

        return;
    }

    progress.value = 0;

    try {
        const response = await ApplicationService.uploadDocument(
            props.applicationId,
            props.type,
            file,
            (event) => {
                progress.value = event.total ? Math.round((event.loaded / event.total) * 100) : null;
            },
            capturedLive,
        );
        emit('updated', response.data.data);
    } catch (failure) {
        const errors = failure.response?.data?.errors;
        error.value = errors?.file?.[0] ?? errors?.captured_live?.[0] ?? errors?.document_type?.[0] ?? failure.response?.data?.message ?? failureText(failure);
    } finally {
        progress.value = null;
    }
}

/** Emails a one-time link to take the selfie on a phone, then waits for the selfie to arrive. */
async function sendLink() {
    linkSending.value = true;
    error.value = '';

    try {
        const response = await ApplicationService.sendSelfieLink(props.applicationId);
        linkSentTo.value = response.data.data.email;
        waitForSelfie();
    } catch (failure) {
        error.value = failure.response?.data?.message ?? 'The link could not be sent. Please try again.';
    } finally {
        linkSending.value = false;
    }
}

function waitForSelfie() {
    stopWaiting();
    const until = Date.now() + 30 * 60 * 1000;

    poller = setInterval(async () => {
        try {
            const response = await ApplicationService.current();
            const application = response.data.data;

            if (application?.documents?.some((item) => item.document_type === 'selfie')) {
                stopWaiting();
                linkSentTo.value = '';
                emit('updated', application);
            }
        } catch {
            // Try again at the next beat.
        }

        if (Date.now() > until) {
            stopWaiting();
        }
    }, 4000);
}

function stopWaiting() {
    clearInterval(poller);
    poller = null;
}

async function remove() {
    try {
        const response = await ApplicationService.deleteDocument(props.applicationId, props.document.id);
        emit('updated', response.data.data);
    } catch {
        error.value = 'The document could not be removed. Please try again.';
    }
}

watch(() => props.document?.id, loadPreview, { immediate: true });
onBeforeUnmount(() => {
    revokePreview();
    stopWaiting();
});
</script>
