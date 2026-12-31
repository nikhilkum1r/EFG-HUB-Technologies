<template>
    <div>
        <header class="border-b border-line bg-section">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
                <div class="relative pl-5">
                    <span class="absolute top-1 left-0 h-10 w-1 bg-accent" aria-hidden="true"></span>
                    <h1 class="text-3xl leading-tight font-light tracking-tight text-heading sm:text-5xl">Connect with us</h1>
                </div>
            </div>
        </header>

        <div class="mx-auto grid max-w-6xl gap-12 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-12 lg:gap-16">
            <section aria-labelledby="contact-form-heading" class="lg:col-span-7">
                <h2 id="contact-form-heading" class="sr-only">Send us a message</h2>
                <p class="mb-8 text-base leading-relaxed text-body">
                    If you have a question about our services or about opening an account, please get in touch by filling out the form below. We will reply by
                    email.
                </p>
                <ContactForm />
            </section>

            <aside aria-labelledby="further-information-heading" class="lg:col-span-5">
                <div class="bg-section px-6 py-8 sm:px-10">
                    <h2 id="further-information-heading" class="text-2xl font-light tracking-tight text-heading">Further information</h2>

                    <ul class="mt-5 space-y-3 text-sm font-semibold">
                        <li v-for="link in links" :key="link.name">
                            <RouterLink :to="{ name: link.name }" class="inline-flex items-center gap-2 text-heading hover:text-accent">
                                {{ link.label }}
                                <SiteIcon name="chevron-right" size="h-4 w-4" class="text-accent" />
                            </RouterLink>
                        </li>
                    </ul>

                    <dl v-if="settings.address || settings.office_hours" class="mt-8 space-y-4 border-t border-line pt-6 text-sm">
                        <div v-if="settings.address">
                            <dt class="text-muted">Address</dt>
                            <dd class="mt-0.5 text-heading">{{ settings.address }}</dd>
                        </div>
                        <div v-if="settings.office_hours">
                            <dt class="text-muted">Office hours</dt>
                            <dd class="mt-0.5 text-heading">{{ settings.office_hours }}</dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { useSiteStore } from '@/stores/siteStore.js';
import ContactForm from '@/components/site/ContactForm.vue';
import SiteIcon from '@/components/site/SiteIcon.vue';

/** The enquiry form; the site publishes no phone number or email address. */
const site = useSiteStore();
const settings = computed(() => site.settings ?? {});

const links = [
    { name: 'faq', label: 'Frequently asked questions' },
    { name: 'security', label: 'How we protect your account' },
];
</script>
