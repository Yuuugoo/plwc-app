<script setup>
import { Head } from '@inertiajs/vue3';
import LandingPageNav from '@/Components/LandingPageNav.vue';
import Footer from '@/Components/Footer.vue';
import PageHero from '@/Components/PageHero.vue';
import { vReveal } from '@/Directives/reveal';
import { ref, reactive, onMounted, onUnmounted } from 'vue';

defineProps({
    canLogin: {
        type: Boolean,
    },
});

const activeTab = ref('timeline');
const selectedEra = ref(null);
const activeImage = ref(null);
// Photos that failed to load get a placeholder instead of a broken-image icon
const failedImages = reactive(new Set());

const galleryImages = ref([
    {
        era: '2010',
        images: [
            { url: '/api/placeholder/800/600', caption: 'First Church Building, 2010', alt: 'Historical church building' },
            { url: '/api/placeholder/800/600', caption: 'Sample Milestone Event, 2010', alt: 'Sample Milestone Event' },
            { url: '/api/placeholder/800/600', caption: 'First Choir Group, 2010', alt: 'Church choir' },
        ]
    },
    {
        era: 'Pandemic',
        images: [
            { url: '/api/placeholder/800/600', caption: 'New Sanctuary Construction, 2020', alt: 'Online Worship' },
            { url: '/api/placeholder/800/600', caption: 'Youth Group Formation, 2021', alt: 'Youth group' },
            { url: '/api/placeholder/800/600', caption: 'First Mission Trip, 2020', alt: 'Mission trip' },
        ]
    },
    {
        era: 'Current',
        images: [
            { url: '/api/placeholder/800/600', caption: 'Community Center Opening, 2010', alt: 'Community center' },
            { url: '/api/placeholder/800/600', caption: 'Modern Worship Service, 2020', alt: 'Modern worship' },
            { url: '/api/placeholder/800/600', caption: 'Church Today, 2024', alt: 'Current church' },
        ]
    }
]);

const milestones = ref([
    {
        era: '2010',
        title: 'Sample Timeline 1',
        period: '2010',
        description: 'Sample Description 1',
        details: [
            { year: 2010, event: 'Sample ASDASD' },
            { year: 2011, event: 'Sample dADad' },
            { year: 2012, event: 'Sample ASDASD' }
        ]
    },

    {
        era: '2015',
        title: 'Sample Title 2',
        period: '2020-2022',
        description: 'Sample Description 2.',
        details: [
            { year: 2020, event: 'ASDASDzxcasd' },
            { year: 2021, event: 'Casdasd asdas' },
            { year: 2022, event: 'sasdasd n' }
        ]
    },

]);

const showEraDetails = (era) => {
    selectedEra.value = selectedEra.value === era ? null : era;
};

const imageKey = (era, image) => `${era}-${image.caption}`;

const openImage = (era, image) => {
    if (failedImages.has(imageKey(era, image))) return;
    activeImage.value = image;
};

const closeImage = () => {
    activeImage.value = null;
};

const onKeydown = (e) => {
    if (e.key === 'Escape') closeImage();
};
onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Head title="Our Church History" />
    <div class="flex min-h-screen flex-col overflow-x-hidden bg-white">
        <LandingPageNav :canLogin="canLogin" />

        <main class="flex-grow">
            <PageHero
                title="A Legacy of Faith Since 2010"
                description="From humble beginnings to a thriving community of believers, our journey spans over six decades of God's faithfulness and grace."
            >
                <!-- Tabs -->
                <div class="inline-flex rounded-2xl bg-white/70 p-1.5 shadow-sm ring-1 ring-slate-900/5 backdrop-blur" role="tablist">
                    <button
                        v-for="tab in [{ id: 'timeline', label: 'Timeline' }, { id: 'gallery', label: 'Photo Gallery' }]"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === tab.id"
                        @click="activeTab = tab.id"
                        class="rounded-xl px-5 py-2.5 text-sm font-semibold transition sm:px-7 sm:text-base"
                        :class="activeTab === tab.id ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'text-slate-600 hover:text-slate-900'"
                    >
                        {{ tab.label }}
                    </button>
                </div>
            </PageHero>

            <section class="px-4 pb-20 pt-4 sm:px-6 lg:px-8 lg:pb-28">
                <div class="mx-auto max-w-5xl">
                    <!-- Timeline -->
                    <ol v-if="activeTab === 'timeline'" class="relative space-y-8 border-l-2 border-indigo-100 pl-6 sm:pl-10">
                        <li v-for="milestone in milestones" :key="milestone.era" v-reveal class="relative">
                            <span class="absolute -left-[33px] top-7 flex h-4 w-4 items-center justify-center rounded-full bg-indigo-600 ring-4 ring-indigo-100 sm:-left-[49px]"></span>

                            <div class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-900/5 transition hover:shadow-lg">
                                <button
                                    type="button"
                                    @click="showEraDetails(milestone.era)"
                                    :aria-expanded="selectedEra === milestone.era"
                                    class="flex w-full flex-col gap-3 p-6 text-left sm:flex-row sm:items-start sm:gap-8 sm:p-8"
                                >
                                    <span class="inline-flex w-max shrink-0 justify-center rounded-full bg-indigo-50 px-3 py-1 text-sm font-bold text-indigo-700 sm:w-28">
                                        {{ milestone.period }}
                                    </span>
                                    <span class="flex-1">
                                        <span class="block text-xl font-bold text-slate-900 sm:text-2xl">{{ milestone.title }}</span>
                                        <span class="mt-2 block text-slate-600">{{ milestone.description }}</span>
                                    </span>
                                    <svg
                                        class="hidden h-6 w-6 shrink-0 text-slate-400 transition sm:block"
                                        :class="{ 'rotate-180 text-indigo-600': selectedEra === milestone.era }"
                                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                                    ><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <span class="text-sm font-semibold text-indigo-600 sm:hidden">
                                        {{ selectedEra === milestone.era ? 'Hide key events' : 'Show key events' }}
                                    </span>
                                </button>

                                <Transition
                                    enter-active-class="transition duration-300 ease-out"
                                    enter-from-class="-translate-y-2 opacity-0"
                                    leave-active-class="transition duration-200 ease-in"
                                    leave-to-class="-translate-y-2 opacity-0"
                                >
                                    <div v-if="selectedEra === milestone.era" class="border-t border-slate-100 bg-slate-50/60 px-6 py-6 sm:px-8">
                                        <h4 class="text-sm font-semibold uppercase tracking-widest text-slate-500">Key Events</h4>
                                        <ul class="mt-4 space-y-3">
                                            <li v-for="detail in milestone.details" :key="detail.year" class="flex gap-4">
                                                <span class="w-12 shrink-0 font-bold text-indigo-600">{{ detail.year }}</span>
                                                <span class="text-slate-700">{{ detail.event }}</span>
                                            </li>
                                        </ul>
                                    </div>
                                </Transition>
                            </div>
                        </li>
                    </ol>

                    <!-- Photo gallery -->
                    <div v-else class="space-y-14">
                        <div v-for="era in galleryImages" :key="era.era">
                            <h3 class="flex items-center gap-4 text-2xl font-bold text-slate-900">
                                {{ era.era }}
                                <span class="h-px flex-1 bg-slate-200"></span>
                            </h3>
                            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6">
                                <button
                                    v-for="image in era.images"
                                    :key="image.caption"
                                    type="button"
                                    @click="openImage(era.era, image)"
                                    class="group relative aspect-[4/3] overflow-hidden rounded-2xl bg-slate-100 text-left shadow-sm ring-1 ring-slate-900/5"
                                >
                                    <img
                                        v-if="!failedImages.has(imageKey(era.era, image))"
                                        :src="image.url"
                                        :alt="image.alt"
                                        loading="lazy"
                                        class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                        @error="failedImages.add(imageKey(era.era, image))"
                                    />
                                    <div v-else class="flex h-full w-full items-center justify-center bg-gradient-to-br from-indigo-50 to-sky-100 text-indigo-300">
                                        <svg class="h-12 w-12" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
                                    </div>
                                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-900/80 to-transparent p-4 pt-10">
                                        <p class="text-sm font-medium text-white">{{ image.caption }}</p>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Image modal -->
        <Transition
            enter-active-class="transition duration-200"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-150"
            leave-to-class="opacity-0"
        >
            <div
                v-if="activeImage"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/90 p-4"
                @click.self="closeImage"
            >
                <button type="button" @click="closeImage" class="absolute right-4 top-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20" aria-label="Close">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
                <figure class="max-w-4xl">
                    <img :src="activeImage.url" :alt="activeImage.alt" class="max-h-[80vh] w-auto rounded-xl" />
                    <figcaption class="mt-4 text-center text-white">{{ activeImage.caption }}</figcaption>
                </figure>
            </div>
        </Transition>

        <Footer />
    </div>
</template>
