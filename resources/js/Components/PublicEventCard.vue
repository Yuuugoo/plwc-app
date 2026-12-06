<script setup>
import { CalendarDays, Clock, MapPin } from 'lucide-vue-next';
import { dateBadge, formatDateTime, formatRange, formatTime } from '@/lib/dates';

defineProps({ event: { type: Object, required: true } });

const dayOf = (iso) => formatDateTime(iso, { year: 'numeric', month: 'numeric', day: 'numeric' });
/** The date is on its own line, so show just the time unless the event spans days. */
const timeText = (e) => {
    if (!e.ends_at) return formatTime(e.starts_at);
    return dayOf(e.starts_at) === dayOf(e.ends_at) ? `${formatTime(e.starts_at)} – ${formatTime(e.ends_at)}` : formatRange(e.starts_at, e.ends_at);
};
</script>

<template>
    <article class="group flex flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl">
        <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-br from-indigo-500 via-indigo-600 to-sky-500">
            <img
                v-if="event.thumb"
                :src="event.thumb"
                :alt="event.title"
                loading="lazy"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
            />
            <div v-else class="flex h-full items-center justify-center p-8 text-center">
                <span class="text-2xl font-bold leading-tight text-white/90">{{ event.title }}</span>
            </div>
            <div class="absolute left-4 top-4 rounded-2xl bg-white/95 px-3 py-2 text-center shadow-md backdrop-blur">
                <span class="block text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ dateBadge(event.starts_at).month }}</span>
                <span class="block text-2xl font-bold leading-none text-slate-900">{{ dateBadge(event.starts_at).day }}</span>
            </div>
        </div>

        <div class="flex flex-1 flex-col p-6">
            <h3 class="text-xl font-bold tracking-tight text-slate-900 transition group-hover:text-indigo-600">{{ event.title }}</h3>
            <p v-if="event.description" class="mt-2 flex-1 whitespace-pre-line text-slate-600">{{ event.description }}</p>
            <div v-else class="flex-1" />

            <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm text-slate-600">
                <div class="flex items-center gap-2">
                    <dt class="sr-only">Date</dt>
                    <CalendarDays class="h-4 w-4 shrink-0 text-indigo-500" />
                    <dd>{{ formatDateTime(event.starts_at, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) }}</dd>
                </div>
                <div class="flex items-center gap-2">
                    <dt class="sr-only">Time</dt>
                    <Clock class="h-4 w-4 shrink-0 text-indigo-500" />
                    <dd>{{ timeText(event) }}</dd>
                </div>
                <div v-if="event.location" class="flex items-center gap-2">
                    <dt class="sr-only">Location</dt>
                    <MapPin class="h-4 w-4 shrink-0 text-indigo-500" />
                    <dd>{{ event.location }}</dd>
                </div>
            </dl>
        </div>
    </article>
</template>
