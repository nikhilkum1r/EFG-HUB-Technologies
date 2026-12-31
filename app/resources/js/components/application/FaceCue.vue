<template>
    <svg :key="cue" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" :class="['face-cue', `face-cue--${cue}`]" aria-hidden="true">
        <template v-if="cue === 'done'">
            <circle class="cue-done-ring" cx="32" cy="32" r="24" />
            <path class="cue-done-tick" d="M21 33l8 8 15-17" />
        </template>

        <template v-else-if="cue === 'blocked'">
            <circle cx="32" cy="32" r="22" />
            <path d="M32 20v15" />
            <circle cx="32" cy="43" r="1.2" fill="currentColor" />
        </template>

        <template v-else-if="cue === 'restart'">
            <g class="cue-spin">
                <path d="M46 26a15 15 0 1 0 1 10" />
                <path d="M47 16v10H37" />
            </g>
        </template>

        <template v-else>
            <!-- Things around the head -->
            <ellipse v-if="cue === 'place'" class="cue-oval" cx="32" cy="31" rx="18" ry="23" stroke-dasharray="3 3" stroke-width="1.5" />
            <g v-if="cue === 'light'" class="cue-rays">
                <path d="M32 2v5M32 57v5M5 32h5M54 32h5M12 12l4 4M48 48l4 4M52 12l-4 4M16 48l-4 4" />
            </g>
            <g v-if="cue === 'closer' || cue === 'back'" class="cue-corners" stroke-width="1.8">
                <path d="M8 18V8h10M46 8h10v10M56 46v10H46M18 56H8V46" />
            </g>
            <path v-if="cue === 'left'" class="cue-arrow" d="M42 8Q32 3 22 8M22 8l4-4M22 8l5 2" />
            <path v-if="cue === 'right'" class="cue-arrow" d="M22 8Q32 3 42 8M42 8l-4-4M42 8l-5 2" />
            <path v-if="cue === 'move-left'" class="cue-chevrons" d="M10 26l-6 6 6 6M16 26l-6 6 6 6" />
            <path v-if="cue === 'move-right'" class="cue-chevrons" d="M54 26l6 6-6 6M48 26l6 6-6 6" />
            <path v-if="cue === 'move-up'" class="cue-chevrons" d="M26 9l6-6 6 6M26 14l6-6 6 6" />
            <path v-if="cue === 'move-down'" class="cue-chevrons" d="M26 55l6 6 6-6M26 50l6 6 6-6" />
            <circle v-if="cue === 'hold'" class="cue-hold-ring" cx="32" cy="32" r="27" stroke-width="2.5" />
            <g v-if="cue === 'one'" class="cue-second" opacity="0.5">
                <ellipse cx="52" cy="36" rx="8" ry="10" />
                <path d="M46 26l12 20M58 26L46 46" />
            </g>

            <!-- The head -->
            <g class="cue-head">
                <path class="cue-shoulders" d="M10 63c1.5-6.5 7-9.5 14-10.5M54 63c-1.5-6.5-7-9.5-14-10.5" />
                <ellipse class="cue-skull" cx="32" cy="31" rx="14" ry="18" />
                <path class="cue-hair" d="M18.6 26Q21 15 32 15.6Q43 15 45.4 26" stroke-width="1.6" />
                <g class="cue-features">
                    <g class="cue-eyes">
                        <ellipse class="cue-eye" cx="26" cy="29" rx="1.8" ry="2.2" fill="currentColor" stroke="none" />
                        <ellipse class="cue-eye" cx="38" cy="29" rx="1.8" ry="2.2" fill="currentColor" stroke="none" />
                    </g>
                    <path class="cue-nose" d="M32 31v5h-2" stroke-width="1.6" />
                    <path class="cue-mouth-flat" d="M27.5 41.5h9" />
                    <path class="cue-mouth-smile" d="M26.5 40Q32 46 37.5 40" />
                    <ellipse class="cue-mouth-open" cx="32" cy="41.5" rx="3.5" ry="3.5" />
                </g>
            </g>
        </template>
    </svg>
</template>

<script setup>
/**
 * The small animated face beside each selfie instruction (blink, turn left / right, open the
 * mouth, smile, move, closer / back, more light, hold still, done). Line art in the current text
 * colour; the movement is CSS in resources/css/app.css ("Selfie face cues") and stops for
 * customers who ask for reduced motion, leaving the end pose.
 */
defineProps({ cue: { type: String, default: 'place' } });
</script>
