<script setup>
import { Head } from '@inertiajs/vue3';
import LandingPageNav from '@/Components/LandingPageNav.vue';
import Footer from '@/Components/Footer.vue';
import FriendsCard from '@/Components/FriendsCard.vue';
import LandingEvents from '@/Components/LandingEvents.vue';
import TimeSched from '@/Components/TimeSched.vue';
import { vReveal } from '@/Directives/reveal';

defineProps({
    canLogin: Boolean,
    events: { type: Array, default: () => [] },
});
</script>

<template>
    <Head>
        <title>Philippine Lake-Wood Church | Welcome to Our Community</title>
        <meta
            name="description"
            content="Join us for worship, fellowship & growth."
            head-key="description"
        />
    </Head>

    <div class="flex min-h-screen flex-col overflow-x-hidden bg-white">
        <LandingPageNav :canLogin="canLogin" />

        <main class="flex-grow">
            <!-- HERO -->
            <section class="relative isolate flex min-h-[100svh] items-center justify-center bg-cloud-bg bg-cover bg-center bg-no-repeat">
                <!-- soft fade into the next section -->
                <div class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-40 bg-gradient-to-b from-transparent to-white"></div>

                <div class="mx-auto max-w-5xl px-6 pb-24 pt-32 text-center sm:pt-36">
                    <h1 class="text-[2.6rem] font-extrabold leading-[1.05] tracking-tight text-slate-900 min-[400px]:text-5xl sm:text-6xl lg:text-8xl">
                        {{ $t('landing.title') }}
                    </h1>
                    <p class="mt-3 bg-gradient-to-r from-indigo-600 via-blue-600 to-sky-500 bg-clip-text text-3xl font-bold tracking-tight text-transparent sm:text-4xl lg:text-6xl">
                        {{ $t('landing.subtitle') }}
                    </p>

                    <figure class="mx-auto mt-10 max-w-2xl rounded-2xl border border-white/70 bg-white/55 px-6 py-5 shadow-lg shadow-sky-900/5 backdrop-blur-md sm:px-10">
                        <blockquote class="text-lg font-medium leading-relaxed text-slate-700 sm:text-xl">
                            {{ $t('landing.quote') }}
                            <span class="block sm:inline">&ldquo;{{ $t('landing.quote_continued') }}&rdquo;</span>
                        </blockquote>
                        <figcaption class="mt-2 text-sm font-semibold uppercase tracking-widest text-indigo-600">
                            {{ $t('landing.verse') }}
                        </figcaption>
                    </figure>

                    <div class="mt-10 flex flex-col items-center justify-center gap-3 sm:flex-row sm:gap-4">
                        <a href="#visit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-base font-semibold text-white shadow-lg shadow-indigo-600/30 transition hover:-translate-y-0.5 hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 sm:w-auto">
                            {{ $t('landing.hero.cta_visit') }}
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                        </a>
                        <a href="#events" class="inline-flex w-full items-center justify-center rounded-xl border border-slate-900/10 bg-white/80 px-6 py-3 text-base font-semibold text-slate-800 shadow-sm backdrop-blur transition hover:-translate-y-0.5 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 sm:w-auto">
                            {{ $t('landing.hero.cta_events') }}
                        </a>
                    </div>
                </div>

                <a href="#visit" class="absolute bottom-8 left-1/2 hidden -translate-x-1/2 text-slate-500 transition hover:text-indigo-600 sm:block" aria-label="Scroll to next section">
                    <svg class="h-6 w-6 animate-bounce" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" /></svg>
                </a>
            </section>

            <!-- SERVICE SCHEDULE + NEWCOMERS -->
            <section id="visit" class="scroll-mt-24 px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                <div class="mx-auto max-w-7xl">
                    <div v-reveal class="mx-auto mb-12 max-w-2xl text-center">
                        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-indigo-600">{{ $t('landing.sched.eyebrow') }}</p>
                        <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $t('landing.sched.heading') }}</h2>
                    </div>

                    <div class="grid gap-8 lg:grid-cols-3">
                        <div v-reveal class="lg:col-span-2">
                            <TimeSched id="time-sched-section" />
                        </div>
                        <div v-reveal="150">
                            <FriendsCard />
                        </div>
                    </div>
                </div>
            </section>

            <!-- EVENTS -->
            <section id="events" class="scroll-mt-24 bg-slate-50 px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                <div v-reveal class="mx-auto max-w-7xl">
                    <LandingEvents :events="events" />
                </div>
            </section>
        </main>

        <Footer />
    </div>
</template>
