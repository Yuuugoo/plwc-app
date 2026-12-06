<script setup>
import { Head } from '@inertiajs/vue3';
import LandingPageNav from '@/Components/LandingPageNav.vue';
import Footer from '@/Components/Footer.vue';
import PageHero from '@/Components/PageHero.vue';
import PublicEventCard from '@/Components/PublicEventCard.vue';
import { vReveal } from '@/Directives/reveal';

/** Upcoming events marked "show on the public website" in the admin. */
defineProps({
    canLogin: Boolean,
    events: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Events" />
    <div class="flex min-h-screen flex-col overflow-x-hidden bg-white">
        <LandingPageNav :canLogin="canLogin" />

        <main class="flex-grow">
            <PageHero :title="$t('events.hero-title')" :description="$t('events.hero-description')" />

            <section class="px-4 pb-20 pt-4 sm:px-6 lg:px-8 lg:pb-28">
                <div class="mx-auto max-w-7xl">
                    <div v-if="events.length" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
                        <PublicEventCard
                            v-for="(event, i) in events"
                            :key="event.id"
                            v-reveal="(i % 3) * 120"
                            :event="event"
                        />
                    </div>

                    <div v-else class="flex flex-col items-center rounded-3xl border-2 border-dashed border-slate-200 px-6 py-16 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        </span>
                        <p class="mt-4 max-w-md text-lg font-medium text-slate-700">{{ $t('landing.events.empty') }}</p>
                    </div>
                </div>
            </section>
        </main>

        <Footer />
    </div>
</template>
