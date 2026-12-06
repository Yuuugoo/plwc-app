<script setup>
import { Link } from '@inertiajs/vue3';
import PublicEventCard from '@/Components/PublicEventCard.vue';

/** The next few public events (from the admin's Events page). */
defineProps({ events: { type: Array, default: () => [] } });
</script>

<template>
    <div>
        <div class="mb-10 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-indigo-600">{{ $t('landing.events.eyebrow') }}</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $t('landing.events.title') }}</h2>
            </div>
            <Link
                v-if="events.length"
                :href="route('event')"
                class="inline-flex items-center gap-2 self-start font-semibold text-indigo-600 transition hover:gap-3 hover:text-indigo-700 sm:self-auto"
            >
                {{ $t('landing.events.view_all') }}
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
            </Link>
        </div>

        <div v-if="events.length" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <PublicEventCard v-for="event in events" :key="event.id" :event="event" />
        </div>

        <div v-else class="flex flex-col items-center rounded-3xl border-2 border-dashed border-slate-200 bg-white px-6 py-16 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
            </span>
            <p class="mt-4 max-w-md text-lg font-medium text-slate-700">{{ $t('landing.events.empty') }}</p>
        </div>
    </div>
</template>
