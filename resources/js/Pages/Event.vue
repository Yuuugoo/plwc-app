<script setup>
import { Head } from '@inertiajs/vue3';
import LandingPageNav from '@/Components/LandingPageNav.vue';
import Footer from '@/Components/Footer.vue';
import PageHero from '@/Components/PageHero.vue';
import { vReveal } from '@/Directives/reveal';

// Month/day for the date badge on each event card
const badge = (dateString) => {
    const d = new Date(dateString);
    if (isNaN(d.getTime())) return null;
    return {
        month: d.toLocaleString('default', { month: 'short', timeZone: 'Asia/Manila' }),
        day: d.toLocaleString('default', { day: 'numeric', timeZone: 'Asia/Manila' }),
    };
};

const props = defineProps({
    canLogin: {
        type: Boolean,
    },
    events: {
        type: Array,
        default: () => [
            {
                id: 1,
                title: 'Dance Competition',
                date: 'October 27, 2024',
                time: '1:00 PM - 2:00 PM',
                location: 'Covered Court',
                description: 'Sample Event 1',
                image: '/images/dc_bg.jpg'
            },
            {
                id: 2,
                title: 'Church Anniversary',
                date: 'October 27, 2024',
                time: '2:00 PM - 4:00 PM',
                location: 'Sanctuary',
                description: 'Sample Event 2',
                image: '/images/anniv_bg.jpg'
            },
            {
                id: 3,
                title: 'Sports Fest',
                date: 'November 10, 2024',
                time: '12:00 PM - 5:00 PM',
                location: 'Covered Court',
                description: 'Sample Event 3',
                image: '/images/sfest_bg.jpg'
            },
        ]
    }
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
                        <article
                            v-for="(event, i) in events"
                            :key="event.id"
                            v-reveal="(i % 3) * 120"
                            class="group flex flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl"
                        >
                            <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
                                <img
                                    :src="event.image"
                                    :alt="event.title"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                />
                                <div v-if="badge(event.date)" class="absolute left-4 top-4 rounded-2xl bg-white/95 px-3 py-2 text-center shadow-md backdrop-blur">
                                    <span class="block text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ badge(event.date).month }}</span>
                                    <span class="block text-2xl font-bold leading-none text-slate-900">{{ badge(event.date).day }}</span>
                                </div>
                            </div>

                            <div class="flex flex-1 flex-col p-6">
                                <h3 class="text-xl font-bold tracking-tight text-slate-900 transition group-hover:text-indigo-600">
                                    {{ event.title }}
                                </h3>
                                <p class="mt-2 flex-1 text-slate-600">{{ event.description }}</p>

                                <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm text-slate-600">
                                    <div class="flex items-center gap-2">
                                        <dt class="sr-only">Date</dt>
                                        <svg class="h-4 w-4 shrink-0 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                        <dd>{{ event.date }}</dd>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <dt class="sr-only">Time</dt>
                                        <svg class="h-4 w-4 shrink-0 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        <dd>{{ event.time }}</dd>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <dt class="sr-only">Location</dt>
                                        <svg class="h-4 w-4 shrink-0 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                        <dd>{{ event.location }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </article>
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
