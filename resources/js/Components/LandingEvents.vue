<script setup>
import { ref, onMounted, computed } from 'vue'
import { Link } from '@inertiajs/vue3'

// Month/day for the date badge on each event card
const badge = (dateString) => {
  const d = new Date(dateString)
  return {
    month: d.toLocaleString('default', { month: 'short', timeZone: 'Asia/Manila' }),
    day: d.toLocaleString('default', { day: 'numeric', timeZone: 'Asia/Manila' }),
  }
}

const currentMonth = ref('')
const currentYear = ref('')

// Set to true if you fetch events from an API.
// Since your events are static here, we turn it off right away after mounted.
const isLoading = ref(true)

// How many skeleton cards to show
const skeletonCount = 3

onMounted(() => {
  const date = new Date()
  currentMonth.value = date.toLocaleString('default', {
    month: 'long',
    timeZone: 'Asia/Manila',
  })
  currentYear.value = date.toLocaleString('default', {
    year: 'numeric',
    timeZone: 'Asia/Manila',
  })

  isLoading.value = false
})

const events = ref([
  {
    id: 1,
    title: 'Dance Competition',
    date: 'October 27, 2024',
    time: '1:00 PM - 2:00 PM',
    location: 'Covered Court',
    description: 'Sample Event 1',
    image: '/images/dc_bg.jpg',
  },
  {
    id: 2,
    title: 'Church Anniversary',
    date: 'October 27, 2024',
    time: '2:00 PM - 4:00 PM',
    location: 'Sanctuary',
    description: 'Sample Event 2',
    image: '/images/ronniel.jpg',
  },
  {
    id: 3,
    title: 'Sports Fest',
    date: 'November 24, 2024',
    time: '12:00 PM - 5:00 PM',
    location: 'Covered Court',
    description: 'Annual Sports Fest of PLWC',
    image: '/images/sfest_bg.jpg',
  },
])

const currentEvents = computed(() => {
  return events.value.filter((event) => {
    const eventDate = new Date(event.date)
    const eventMonth = eventDate.toLocaleString('default', {
      month: 'long',
      timeZone: 'Asia/Manila',
    })
    return eventMonth === currentMonth.value
  })
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="mb-10 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-indigo-600">
          {{ $t('landing.events.eyebrow') }}
        </p>
        <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
          {{ $t('landing.events.title') }} {{ currentMonth }} {{ currentYear }}
        </h2>
      </div>
      <Link
        v-if="isLoading || currentEvents.length"
        :href="route('event')"
        class="inline-flex items-center gap-2 self-start font-semibold text-indigo-600 transition hover:gap-3 hover:text-indigo-700 sm:self-auto"
      >
        {{ $t('landing.events.view_all') }}
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
      </Link>
    </div>

    <!-- SKELETON (while loading) -->
    <div v-if="isLoading" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <div
        v-for="n in skeletonCount"
        :key="`skeleton-${n}`"
        class="animate-pulse overflow-hidden rounded-3xl bg-white ring-1 ring-slate-900/5"
      >
        <div class="h-52 bg-slate-200"></div>
        <div class="space-y-4 p-6">
          <div class="h-6 w-3/4 rounded bg-slate-200"></div>
          <div class="space-y-2">
            <div class="h-4 w-2/3 rounded bg-slate-200"></div>
            <div class="h-4 w-1/2 rounded bg-slate-200"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- REAL EVENTS -->
    <div v-else-if="currentEvents.length" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <article
        v-for="event in currentEvents"
        :key="event.id"
        class="group flex flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl"
      >
        <div class="relative h-52 overflow-hidden">
          <img
            class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
            :src="event.image"
            :alt="event.title"
            loading="lazy"
          />
          <div class="absolute left-4 top-4 rounded-2xl bg-white/95 px-3 py-2 text-center shadow-md backdrop-blur">
            <span class="block text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ badge(event.date).month }}</span>
            <span class="block text-2xl font-bold leading-none text-slate-900">{{ badge(event.date).day }}</span>
          </div>
        </div>

        <div class="flex flex-1 flex-col p-6">
          <h3 class="text-xl font-bold tracking-tight text-slate-900">{{ event.title }}</h3>
          <p class="mt-2 flex-1 text-slate-600">{{ event.description }}</p>

          <div class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm text-slate-600">
            <p class="flex items-center gap-2">
              <svg class="h-4 w-4 shrink-0 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
              {{ event.time }}
            </p>
            <p class="flex items-center gap-2">
              <svg class="h-4 w-4 shrink-0 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
              {{ event.location }}
            </p>
          </div>
        </div>
      </article>
    </div>

    <!-- EMPTY STATE -->
    <div
      v-else
      class="flex flex-col items-center rounded-3xl border-2 border-dashed border-slate-200 bg-white px-6 py-16 text-center"
    >
      <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
      </span>
      <p class="mt-4 max-w-md text-lg font-medium text-slate-700">{{ $t('landing.events.empty') }}</p>
      <Link
        :href="route('event')"
        class="mt-6 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 font-semibold text-white shadow-md shadow-indigo-600/20 transition hover:bg-indigo-700"
      >
        {{ $t('landing.events.view_all') }}
      </Link>
    </div>
  </div>
</template>