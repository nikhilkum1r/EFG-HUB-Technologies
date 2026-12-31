<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @keydown.esc="close">
            <div
                ref="dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="selfie-title"
                tabindex="-1"
                class="w-full max-w-md bg-card shadow-xl focus:outline-none"
            >
                <div class="flex items-center justify-between border-b border-line px-5 py-3">
                    <h2 id="selfie-title" class="text-base font-medium text-heading">Take your selfie</h2>
                    <button
                        type="button"
                        class="cursor-pointer text-sm text-muted hover:text-heading focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                        @click="close"
                    >
                        Cancel
                    </button>
                </div>

                <div class="p-5">
                    <div v-if="problem" class="border border-danger/40 bg-section px-4 py-6 text-sm text-body" role="alert">
                        <p class="font-medium text-heading">The camera is not available</p>
                        <p class="mt-1">{{ problem }}</p>
                        <button
                            type="button"
                            class="mt-4 cursor-pointer border border-line-strong px-4 py-2 text-sm font-medium text-heading hover:bg-chip"
                            @click="start"
                        >
                            Try again
                        </button>
                    </div>

                    <template v-else>
                        <div class="relative mx-auto aspect-[3/4] w-full max-w-xs overflow-hidden bg-black">
                            <video v-show="!photoUrl" ref="video" class="h-full w-full -scale-x-100 object-cover" autoplay playsinline muted></video>
                            <img v-if="photoUrl" :src="photoUrl" alt="Your photo" class="h-full w-full -scale-x-100 object-cover" />
                            <div v-if="!photoUrl" class="pointer-events-none absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                <div
                                    :class="[
                                        'h-3/4 w-3/5 rounded-[50%] border-2 transition-colors',
                                        faceOk ? 'border-solid border-success' : 'border-dashed border-white/80',
                                    ]"
                                ></div>
                            </div>
                            <p v-if="!ready && !photoUrl" class="absolute inset-0 flex items-center justify-center text-sm text-white">Starting the camera…</p>
                            <div
                                v-if="ready && !photoUrl && mode !== 'manual'"
                                class="absolute inset-x-3 bottom-3 flex items-center gap-3 bg-black/70 px-3 py-2.5 text-white backdrop-blur-sm"
                            >
                                <FaceCue :cue="justDone ? 'done' : cue" class="h-12 w-12 shrink-0" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm leading-snug font-medium" aria-live="polite">{{ guide }}</p>
                                    <div v-if="steps" class="mt-1.5 flex items-center gap-1.5">
                                        <span
                                            v-for="n in steps"
                                            :key="n"
                                            :class="[
                                                'h-1.5 rounded-full transition-all duration-300',
                                                n < step ? 'w-1.5 bg-success' : n === step ? 'w-4 bg-white' : 'w-1.5 bg-white/35',
                                            ]"
                                            aria-hidden="true"
                                        ></span>
                                        <span class="sr-only">Check {{ step }} of {{ steps }}</span>
                                    </div>
                                </div>
                            </div>
                            <div v-if="progress > 0 && !photoUrl" class="absolute inset-x-0 bottom-0 h-1.5 bg-white/30" role="progressbar" :aria-valuenow="Math.round(progress * 100)" aria-valuemin="0" aria-valuemax="100">
                                <div class="h-1.5 bg-success transition-all" :style="{ width: `${progress * 100}%` }"></div>
                            </div>
                        </div>
                        <p v-if="photoUrl" class="mt-3 text-center text-xs text-muted">Check your photo. Use it, or take it again.</p>
                        <p v-else-if="mode === 'manual'" class="mt-3 text-center text-xs text-muted">
                            Automatic capture is not available on this device. Face the camera in good light, keep your face inside the oval and take the
                            photo yourself.
                        </p>
                        <p v-else class="mt-3 text-center text-xs text-muted">
                            <template v-if="mode === 'loading'">On a slow connection this can take a minute; it is downloaded only once. </template>
                            Follow the instructions on the screen. You will be asked to blink and to do three short moves (turn your head or open your
                            mouth), different each time, then to smile. The photo is then taken automatically. Take off sunglasses and hats.
                        </p>
                    </template>
                </div>

                <div v-if="!problem && (photoUrl || mode === 'manual')" class="flex gap-3 border-t border-line px-5 py-3">
                    <template v-if="photoUrl">
                        <button
                            type="button"
                            class="flex-1 cursor-pointer border border-line-strong px-4 py-2.5 text-sm font-medium text-heading hover:bg-chip"
                            @click="retake"
                        >
                            Retake
                        </button>
                        <button
                            type="button"
                            class="flex-1 cursor-pointer bg-accent px-4 py-2.5 text-sm font-semibold text-on-accent hover:bg-accent-hover"
                            @click="use"
                        >
                            Use this photo
                        </button>
                    </template>
                    <button
                        v-else
                        type="button"
                        :disabled="!ready"
                        class="w-full cursor-pointer bg-accent px-4 py-2.5 text-sm font-semibold text-on-accent hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
                        @click="snap"
                    >
                        Take photo
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import FaceCue from './FaceCue.vue';

/**
 * Takes the selfie live from the front camera. There is no file picker on purpose: the
 * photo has to be taken now. A face guide (faceGuide.js, faceChecks.js) tells the customer
 * how to place their face, asks for a blink and three random moves (head turns, open mouth),
 * then a smile, then takes several frames by itself and keeps the best one. The customer approves it before it is used. If the guide cannot run on the
 * device, the customer takes the photo with the button instead. Emits "captured" with a
 * JPEG File, or "close".
 */
const emit = defineEmits(['captured', 'close']);

const MAX_SIDE = 1280;
const CANDIDATES = 8; // good frames compared before the best one is kept
const SAMPLE_GAP_MS = 120;
const LOST_AFTER_MS = 1000; // the face left the good position for this long: start collecting again
const IMPORT_TIMEOUT_MS = 30000; // the face guide code itself (small); the big files have their own stall check

const dialog = ref(null);
const video = ref(null);
const ready = ref(false);
const problem = ref('');
const photoUrl = ref(null);
const mode = ref('loading'); // loading → auto, or manual when the face guide cannot run
const guide = ref('Getting automatic capture ready…');
const faceOk = ref(false);
const progress = ref(0);
const cue = ref('place');
const step = ref(0);
const steps = ref(0);
const justDone = ref(false);
let justDoneTimer = 0;
let stream = null;
let photoBlob = null;
let landmarker = null;
let guideModule = null;
let frameId = 0;
let lastVideoTime = -1;
let frameCount = 0;
let light = 255;
let session = null;
let collected = 0;
let best = null;
let lastGoodAt = 0;
let lastSampleAt = 0;
const probe = document.createElement('canvas');

function describe(failure) {
    switch (failure?.name) {
        case 'NotAllowedError':
        case 'SecurityError':
            return 'Camera access was blocked. Allow the camera for this website in your browser settings, then try again.';
        case 'NotFoundError':
        case 'OverconstrainedError':
            return 'No camera was found on this device. Please use a phone, tablet or computer with a camera.';
        case 'NotReadableError':
            return 'Another app is using the camera. Close it and try again.';
        default:
            return 'The camera could not be started. Please try again.';
    }
}

function stop() {
    stopGuide();
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
    ready.value = false;
}

async function start() {
    problem.value = '';

    if (!navigator.mediaDevices?.getUserMedia) {
        problem.value = 'This browser cannot use the camera here. Please open the page in an up-to-date browser over a secure (https) connection.';

        return;
    }

    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 1280 } }, audio: false });
        await nextTick();
        video.value.srcObject = stream;
        await video.value.play();
        ready.value = true;
        startGuide();
    } catch (failure) {
        stop();
        problem.value = describe(failure);
    }
}

/** Loads the face guide (once); falls back to the manual button when it cannot run here. */
async function prepareGuide() {
    try {
        const timeout = new Promise((resolve, reject) => setTimeout(() => reject(new Error('timeout')), IMPORT_TIMEOUT_MS));
        guideModule ??= await Promise.race([import('./faceGuide.js'), timeout]);
        landmarker = await guideModule.loadFaceLandmarker(showLoading);
        mode.value = 'auto';
        startGuide();
    } catch {
        useManual();
    }
}

/** How far the face guide download is, in the instruction band. */
function showLoading({ loaded, total }) {
    if (mode.value !== 'loading') {
        return;
    }

    const amount = total ? `${Math.min(99, Math.floor((loaded / total) * 100))}%` : `${(loaded / 1048576).toFixed(1)} MB`;
    guide.value = loaded ? `Getting automatic capture ready… ${amount}` : 'Getting automatic capture ready…';
}

function useManual() {
    stopGuide();
    mode.value = 'manual';
    faceOk.value = false;
}

function resetCandidates() {
    collected = 0;
    best = null;
    progress.value = 0;
}

function startGuide() {
    if (mode.value !== 'auto' || !ready.value || photoUrl.value) {
        return;
    }

    cancelAnimationFrame(frameId);
    session = guideModule.createSession();
    lastVideoTime = -1;
    resetCandidates();
    guide.value = 'Place your face inside the oval';
    frameId = requestAnimationFrame(checkFrame);
}

function stopGuide() {
    cancelAnimationFrame(frameId);
    frameId = 0;
    faceOk.value = false;
    step.value = 0;
    steps.value = 0;
    cue.value = 'place';
    progress.value = 0;
}

/** One camera frame: check the face, tell the customer what to do, keep the best good frame. */
function checkFrame() {
    frameId = requestAnimationFrame(checkFrame);
    const element = video.value;

    if (!element || element.readyState < 2 || element.currentTime === lastVideoTime) {
        return;
    }

    lastVideoTime = element.currentTime;

    try {
        if (frameCount++ % 10 === 0) {
            light = guideModule.brightness(element, probe);
        }

        const now = performance.now();
        const result = landmarker.detectForVideo(element, now);
        const check = guideModule.assessFace(result, {
            videoWidth: element.videoWidth,
            videoHeight: element.videoHeight,
            boxWidth: element.clientWidth,
            boxHeight: element.clientHeight,
            light,
            now,
        }, session);

        guide.value = check.message;
        cue.value = check.cue;

        // A finished action: show a green tick for a moment.
        if (check.step > step.value && step.value > 0 && !check.restarted) {
            justDone.value = true;
            clearTimeout(justDoneTimer);
            justDoneTimer = setTimeout(() => (justDone.value = false), 900);
        }

        step.value = check.step;
        steps.value = check.steps;
        faceOk.value = check.ok;

        if (check.blocked) {
            stopGuide();

            return;
        }

        if (check.restarted) {
            resetCandidates();
        }

        if (!check.ok) {
            if (collected && now - lastGoodAt > LOST_AFTER_MS) {
                resetCandidates();
            }

            return;
        }

        lastGoodAt = now;

        if (now - lastSampleAt < SAMPLE_GAP_MS) {
            return;
        }

        lastSampleAt = now;
        const frame = frameCanvas();
        const quality = check.quality;
        const score =
            guideModule.sharpness(frame, probe) *
            (0.5 + 0.5 * quality.eyes) *
            (0.5 + 0.5 * Math.max(0, quality.centre)) *
            (0.7 + 0.3 * Math.min(1, quality.smile));

        if (!best || score > best.score) {
            best = { frame, score };
        }

        collected++;
        progress.value = collected / CANDIDATES;

        if (collected >= CANDIDATES) {
            const chosen = best.frame;
            stopGuide();
            keep(chosen);
        }
    } catch {
        useManual();
    }
}

/** The current camera frame on a canvas, at most 1280 px on the longest side. */
function frameCanvas() {
    const width = video.value.videoWidth;
    const height = video.value.videoHeight;
    const scale = Math.min(1, MAX_SIDE / Math.max(width, height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(width * scale);
    canvas.height = Math.round(height * scale);
    canvas.getContext('2d').drawImage(video.value, 0, 0, canvas.width, canvas.height);

    return canvas;
}

function keep(canvas) {
    canvas.toBlob(
        (blob) => {
            if (!blob) {
                problem.value = 'The photo could not be taken. Please try again.';

                return;
            }

            photoBlob = blob;
            photoUrl.value = URL.createObjectURL(blob);
        },
        'image/jpeg',
        0.9,
    );
}

function snap() {
    keep(frameCanvas());
}

function retake() {
    if (photoUrl.value) {
        URL.revokeObjectURL(photoUrl.value);
    }

    photoUrl.value = null;
    photoBlob = null;
    startGuide();
}

function use() {
    emit('captured', new File([photoBlob], 'selfie.jpg', { type: 'image/jpeg' }));
    close();
}

function close() {
    stop();
    emit('close');
}

onMounted(async () => {
    dialog.value?.focus();
    prepareGuide();
    await start();
});

onBeforeUnmount(() => {
    stop();

    if (photoUrl.value) {
        URL.revokeObjectURL(photoUrl.value);
    }
});
</script>
