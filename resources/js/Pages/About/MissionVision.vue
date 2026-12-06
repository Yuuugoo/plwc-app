<script setup>
import { Head } from '@inertiajs/vue3';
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

const icons = {
    cap: 'M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5',
    globe: 'M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418',
    sparkles: 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z',
    flag: 'M3 3v1.5M3 21v-6m0 0l2.77-.693a9 9 0 016.208.682l.108.054a9 9 0 006.086.71l3.114-.732a48.524 48.524 0 01-.005-10.499l-3.11.732a9 9 0 01-6.085-.711l-.108-.054a9 9 0 00-6.208-.682L3 4.5M3 15V4.5',
    sun: 'M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z',
    book: 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25',
    church: 'M12 2v4m-2-2h4M5 21V11l7-5 7 5v10M9 21v-5a3 3 0 016 0v5',
};

// Every section uses the same heading + numbered-card layout, so the page stays consistent.
const sections = [
    {
        id: 'mission',
        eyebrow: 'Our Mission',
        title: 'Reaching Campuses, Transforming the Nation',
        // Mission statement as provided by the church
        items: [
            { icon: icons.cap, title: 'Evangelize the Universities', text: 'To evangelize the prestigious universities of the Philippines.' },
            { icon: icons.globe, title: 'Transform the Nation', text: 'To transform the political, economic, educational, and cultural spheres of the Philippines through the gospel.' },
        ],
    },
    {
        id: 'vision',
        eyebrow: 'Our Vision',
        title: 'Raising Leaders for the Philippines and the Church',
        // Vision statement as provided by the church
        items: [
            { icon: icons.sparkles, title: 'Secure Outstanding Talents', text: 'To secure outstanding talents through evangelism and scholarship ministries.' },
            { icon: icons.flag, title: 'Nurture Future Leaders', text: 'To nurture these individuals into leaders of the Philippines and the church through discipleship training.' },
        ],
    },
    {
        id: 'values',
        eyebrow: 'Our Core Values',
        title: 'What We Stand For',
        // Placeholder descriptions: replace with the church's own wording
        items: [
            { icon: icons.sun, title: 'God-Centered', text: "Share the message of Christ's love through worship, fellowship, and service." },
            { icon: icons.book, title: 'Bible-Centered', text: 'Create a welcoming environment where people can grow together in faith.' },
            { icon: icons.church, title: 'Church-Centered', text: 'Reach out to those in need through meaningful service and support.' },
        ],
    },
];
</script>

<template>
    <Head title="Mission & Vision" />
    <div class="flex min-h-screen flex-col overflow-x-hidden bg-white">
        <LandingPageNav :canLogin="canLogin" />

        <main class="flex-grow">
            <PageHero
                id="mission-vision-section"
                title="Transforming Lives Through Christ"
                description="Join us in our journey of faith, fellowship, and spiritual growth"
            />

            <section
                v-for="(section, s) in sections"
                :id="section.id"
                :key="section.id"
                class="px-4 py-16 sm:px-6 lg:px-8 lg:py-24"
                :class="s % 2 === 1 ? 'bg-slate-50' : 'bg-white'"
            >
                <div class="mx-auto max-w-6xl">
                    <SectionHeading v-reveal :eyebrow="section.eyebrow" :title="section.title" />

                    <div
                        class="mx-auto mt-12 grid gap-6"
                        :class="section.items.length === 3 ? 'sm:grid-cols-2 lg:grid-cols-3' : 'max-w-5xl md:grid-cols-2'"
                    >
                        <article
                            v-for="(item, i) in section.items"
                            :key="item.title"
                            v-reveal="i * 120"
                            class="group relative overflow-hidden rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-900/5 transition hover:-translate-y-1 hover:shadow-xl sm:p-8"
                            :class="{ 'sm:col-span-2 lg:col-span-1': section.items.length === 3 && i === 2 }"
                        >
                            <span class="absolute right-6 top-4 text-6xl font-extrabold text-slate-100" aria-hidden="true">0{{ i + 1 }}</span>
                            <span class="relative flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-600 to-blue-500 text-white shadow-md shadow-indigo-600/30">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" /></svg>
                            </span>
                            <h3 class="relative mt-5 text-xl font-bold text-slate-900">{{ item.title }}</h3>
                            <p class="relative mt-2 leading-relaxed text-slate-600 sm:text-lg">{{ item.text }}</p>
                        </article>
                    </div>
                </div>
            </section>
        </main>

        <Footer />
    </div>
</template>
