<script setup>
import { Head, Link } from '@inertiajs/vue3';
import LandingPageNav from '@/Components/LandingPageNav.vue';
import Footer from '@/Components/Footer.vue';
import PageHero from '@/Components/PageHero.vue';
import SectionHeading from '@/Components/SectionHeading.vue';
import { vReveal } from '@/Directives/reveal';

defineProps({
    canLogin: {
        type: Boolean,
    },
});

const explore = [
    {
        route: 'about.mission-vision',
        title: 'Mission & Vision',
        text: 'What we believe, where we are going, and the values that guide us.',
        icon: 'M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
    },
    {
        route: 'about.history',
        title: 'Church History',
        text: 'How God has been faithful to our church family since 2010.',
        icon: 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
    },
];
</script>

<template>
    <Head title="About Us" />
    <div class="flex min-h-screen flex-col overflow-x-hidden bg-white">
        <LandingPageNav :canLogin="canLogin" />

        <main class="flex-grow">
            <PageHero
                :title="$t('about.hero-section')"
                description="Our church has been a beacon of hope and faith in this community for over 14 years. Join us as we share the love of God and strive to make a positive impact in the world."
            />

            <!-- Pastor -->
            <section class="px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
                <div class="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-5 lg:gap-16">
                    <div v-reveal class="lg:col-span-2">
                        <div class="relative mx-auto max-w-sm">
                            <div class="absolute -inset-3 -z-10 rotate-3 rounded-[2rem] bg-gradient-to-br from-indigo-200 to-sky-200"></div>
                            <img
                                src="/images/pastor_bg.jpg"
                                alt="Pastor Kim Youngjin"
                                class="aspect-[4/5] w-full rounded-[2rem] object-cover shadow-xl"
                            />
                        </div>
                    </div>

                    <div v-reveal="150" class="lg:col-span-3">
                        <SectionHeading eyebrow="Meet Our Pastor" title="Pastor Kim Youngjin" align="left" />
                        <p class="mt-6 text-base leading-relaxed text-slate-600 sm:text-lg">
                            Pastor Kim Youngjin has been leading our church with compassion and vision for over a decade. His passion for spreading the word of God has touched the lives of many and continues to inspire our congregation to grow in faith and service.
                        </p>
                        <blockquote class="mt-8 rounded-2xl border-l-4 border-indigo-500 bg-slate-50 p-6 text-base italic leading-relaxed text-slate-700 sm:text-lg">
                            "Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum"
                        </blockquote>
                    </div>
                </div>
            </section>

            <!-- Explore more -->
            <section class="bg-slate-50 px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
                <div class="mx-auto max-w-6xl">
                    <SectionHeading v-reveal eyebrow="Get To Know Us" title="Learn more about our church" />
                    <div class="mt-12 grid gap-6 md:grid-cols-2">
                        <Link
                            v-for="(item, i) in explore"
                            :key="item.route"
                            v-reveal="i * 120"
                            :href="route(item.route)"
                            class="group flex items-start gap-5 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-900/5 transition hover:-translate-y-1 hover:shadow-xl sm:p-8"
                        >
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-600 group-hover:text-white">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" /></svg>
                            </span>
                            <span>
                                <span class="flex items-center gap-2 text-xl font-bold text-slate-900">
                                    {{ item.title }}
                                    <svg class="h-4 w-4 text-indigo-600 transition group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                                </span>
                                <span class="mt-2 block text-slate-600">{{ item.text }}</span>
                            </span>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Call to action -->
            <section class="px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
                <div v-reveal class="relative isolate mx-auto max-w-6xl overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-blue-600 to-violet-600 px-6 py-14 text-center shadow-xl shadow-indigo-600/20 sm:px-12 sm:py-20">
                    <div class="pointer-events-none absolute -right-20 -top-20 -z-10 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 -left-16 -z-10 h-72 w-72 rounded-full bg-sky-300/20 blur-3xl"></div>
                    <SectionHeading
                        dark
                        title="Join Our Community"
                        description="Experience the warmth and fellowship of our church family. We welcome you with open arms!"
                    />
                    <div class="mt-10 flex flex-col justify-center gap-3 sm:flex-row sm:gap-4">
                        <a href="/#visit" class="inline-flex items-center justify-center rounded-xl bg-white px-6 py-3 font-semibold text-indigo-700 shadow-lg transition hover:-translate-y-0.5 hover:bg-indigo-50">
                            Service Times
                        </a>
                        <a href="#footer-section" class="inline-flex items-center justify-center rounded-xl border border-white/40 px-6 py-3 font-semibold text-white transition hover:-translate-y-0.5 hover:bg-white/10">
                            Contact Us
                        </a>
                    </div>
                </div>
            </section>
        </main>

        <Footer id="footer-section" />
    </div>
</template>
