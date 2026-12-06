<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, shallowRef } from 'vue'
import { Head } from '@inertiajs/vue3'
import LandingPageNav from '@/Components/LandingPageNav.vue'
import Footer from '@/Components/Footer.vue'
import PageHero from '@/Components/PageHero.vue'
import { vReveal } from '@/Directives/reveal'

const props = defineProps({
  canLogin: Boolean,
  events: {
    type: Array,
    required: true,
  },
})

// Skeleton controls
// If your events are already fully loaded from Inertia props, keep this false.
// If you fetch events via API, set to true until fetch completes.
const isLoading = ref(false)
const skeletonCount = 6

// Use shallowRef for large datasets that don't need deep reactivity
const selectedEventType = shallowRef('All')
const selectedYear = shallowRef('All')
const showModal = ref(false)
const showImageViewer = ref(false)
const selectedEvent = shallowRef(null)
const currentImageIndex = ref(0)

// Photos that failed to load (e.g. file missing from storage) show a placeholder instead
const failedImages = reactive(new Set())

// Cache for image url parsing
const imageUrlsCache = new Map()

// Optimize image URL parsing
function parseImageUrls(imageUrlString) {
  if (!imageUrlString) return []
  try {
    const cached = imageUrlsCache.get(imageUrlString)
    if (cached) return cached

    // Keep your original logic, but safer
    const match = imageUrlString.match(/(?<=\/storage\/)(.*)/)
    if (!match || !match[0]) return []

    const jsonPart = match[0]
    const result = JSON.parse(jsonPart.replace(/\\/g, ''))
    imageUrlsCache.set(imageUrlString, result)
    return result
  } catch (e) {
    console.error('Error parsing image_url:', e)
    return []
  }
}

// Memoize event processing
const processedEvents = computed(() => {
  return props.events.map((event) => {
    const date = new Date(event.created_at)
    return {
      ...event,
      year: !isNaN(date.getTime()) ? date.getFullYear().toString() : null,
      processedImages: parseImageUrls(event.image_url),
    }
  })
})

// Optimize unique values computation
const eventTypes = computed(() => {
  const types = new Set()
  for (const event of props.events) {
    types.add(event.event_type)
  }
  return ['All', ...Array.from(types)]
})

const eventYears = computed(() => {
  const years = new Set()
  for (const event of processedEvents.value) {
    if (event.year) years.add(event.year)
  }
  return ['All', ...Array.from(years).sort((a, b) => b.localeCompare(a))]
})

// Optimize filtering with memoization
const filteredEvents = computed(() => {
  if (selectedEventType.value === 'All' && selectedYear.value === 'All') {
    return processedEvents.value
  }

  return processedEvents.value.filter((event) => {
    const matchesType = selectedEventType.value === 'All' || event.event_type === selectedEventType.value
    const matchesYear = selectedYear.value === 'All' || event.year === selectedYear.value
    return matchesType && matchesYear
  })
})

// Display images helpers
const getDisplayImages = (event) => {
  return event.processedImages.slice(0, 4).map((src) => `/storage/${src}`)
}

const getAdditionalImagesCount = (event) => {
  return Math.max(0, event.processedImages.length - 4)
}

// Modal handling
const openEventModal = (event) => {
  selectedEvent.value = event
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  selectedEvent.value = null
}

const openImageViewer = (event, index) => {
  selectedEvent.value = event
  currentImageIndex.value = index
  showImageViewer.value = true
}

const closeImageViewer = () => {
  showImageViewer.value = false
  currentImageIndex.value = 0
}

// Image navigation
const nextImage = () => {
  if (!selectedEvent.value) return
  const images = selectedEvent.value.processedImages
  if (!images.length) return
  currentImageIndex.value = (currentImageIndex.value + 1) % images.length
}

const previousImage = () => {
  if (!selectedEvent.value) return
  const images = selectedEvent.value.processedImages
  if (!images.length) return
  currentImageIndex.value = (currentImageIndex.value - 1 + images.length) % images.length
}

// Optimize event listeners
let keydownHandler
onMounted(() => {
  keydownHandler = (e) => {
    if (showImageViewer.value) {
      if (e.key === 'ArrowRight') nextImage()
      if (e.key === 'ArrowLeft') previousImage()
      if (e.key === 'Escape') closeImageViewer()
    }
    if (showModal.value && e.key === 'Escape') {
      closeModal()
    }
  }
  window.addEventListener('keydown', keydownHandler)
})

onUnmounted(() => {
  if (keydownHandler) {
    window.removeEventListener('keydown', keydownHandler)
  }
})
</script>

<template>
  <Head title="Church Gallery" />

  <div class="flex min-h-screen flex-col overflow-x-hidden bg-white">
    <LandingPageNav :canLogin="canLogin" />

    <main class="flex-grow">
      <PageHero :title="$t('gallery.hero-title')">
        <figure class="mx-auto max-w-2xl rounded-2xl border border-white/70 bg-white/55 px-6 py-5 shadow-lg shadow-sky-900/5 backdrop-blur-md sm:px-10">
          <blockquote class="text-base leading-relaxed text-slate-700 sm:text-lg">
            &ldquo;{{ $t('gallery.hero-description') }}&rdquo;
          </blockquote>
          <figcaption class="mt-2 text-sm font-semibold uppercase tracking-widest text-indigo-600">Hebrews 10:24-25</figcaption>
        </figure>
      </PageHero>

      <section class="px-4 pb-20 pt-4 sm:px-6 lg:px-8 lg:pb-28">
        <div class="mx-auto max-w-7xl">
          <!-- Filters -->
          <div class="mb-10 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <!-- event type chips: scroll sideways on small screens -->
            <div class="-mx-4 overflow-x-auto px-4 pb-1 md:mx-0 md:px-0">
              <div class="flex w-max gap-2">
                <button
                  v-for="type in eventTypes"
                  :key="type"
                  type="button"
                  @click="selectedEventType = type"
                  class="whitespace-nowrap rounded-full px-5 py-2 text-sm font-semibold transition"
                  :class="selectedEventType === type
                    ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30'
                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                >
                  {{ type }}
                </button>
              </div>
            </div>

            <div class="relative w-full md:w-48">
              <label for="gallery-year" class="sr-only">Year</label>
              <select
                id="gallery-year"
                v-model="selectedYear"
                class="w-full cursor-pointer appearance-none rounded-xl border-slate-200 bg-white py-2.5 pl-4 pr-10 text-sm font-medium text-slate-700 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
              >
                <option v-for="year in eventYears" :key="year" :value="year">
                  {{ year === 'All' ? 'All Years' : year }}
                </option>
              </select>
            </div>
          </div>

          <!-- Skeleton while loading -->
          <div v-if="isLoading" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
            <div
              v-for="n in skeletonCount"
              :key="`gallery-skel-${n}`"
              class="animate-pulse overflow-hidden rounded-3xl bg-white ring-1 ring-slate-900/5"
            >
              <div class="aspect-[4/3] bg-slate-200"></div>
              <div class="space-y-3 p-6">
                <div class="h-5 w-3/4 rounded bg-slate-200"></div>
                <div class="h-4 w-1/2 rounded bg-slate-200"></div>
              </div>
            </div>
          </div>

          <!-- Empty state -->
          <div
            v-else-if="filteredEvents.length === 0"
            class="flex flex-col items-center rounded-3xl border-2 border-dashed border-slate-200 px-6 py-16 text-center"
          >
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
              <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
            </span>
            <p class="mt-4 max-w-md text-lg font-medium text-slate-700">No events found for the selected filters.</p>
          </div>

          <!-- Gallery grid -->
          <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
            <article
              v-for="(event, i) in filteredEvents"
              :key="event.id"
              v-reveal="(i % 3) * 120"
              class="group flex cursor-pointer flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl"
              @click="openEventModal(event)"
            >
              <div class="aspect-[4/3] overflow-hidden bg-slate-100">
                <div
                  v-if="getDisplayImages(event).length"
                  class="grid h-full gap-0.5"
                  :class="{
                    'grid-cols-1': getDisplayImages(event).length === 1,
                    'grid-cols-2 grid-rows-1': getDisplayImages(event).length === 2,
                    'grid-cols-2 grid-rows-2': getDisplayImages(event).length >= 3,
                  }"
                >
                  <div
                    v-for="(image, index) in getDisplayImages(event)"
                    :key="index"
                    class="relative overflow-hidden"
                    :class="{ 'row-span-2': getDisplayImages(event).length === 3 && index === 0, 'col-span-2': getDisplayImages(event).length === 1 }"
                  >
                    <img
                      v-if="!failedImages.has(image)"
                      :src="image"
                      :alt="'Image from ' + event.event_name"
                      loading="lazy"
                      class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                      @error="failedImages.add(image)"
                    />
                    <div v-else class="flex h-full w-full items-center justify-center bg-gradient-to-br from-indigo-50 to-sky-100 text-indigo-300">
                      <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
                    </div>
                    <div
                      v-if="index === 3 && getAdditionalImagesCount(event) > 0"
                      class="absolute inset-0 flex items-center justify-center bg-slate-900/50 text-xl font-bold text-white"
                    >
                      +{{ getAdditionalImagesCount(event) }}
                    </div>
                  </div>
                </div>
              </div>

              <div class="flex flex-1 flex-col p-5 sm:p-6">
                <h3 class="text-lg font-bold text-slate-900 transition group-hover:text-indigo-600 sm:text-xl">{{ event.event_name }}</h3>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                  <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 font-semibold text-indigo-700">{{ event.event_type }}</span>
                  <span class="text-slate-500">{{ event.year }}</span>
                  <span class="text-slate-500">· {{ event.processedImages.length }} {{ event.processedImages.length === 1 ? 'photo' : 'photos' }}</span>
                </div>
              </div>
            </article>
          </div>
        </div>
      </section>
    </main>

    <!-- Event Modal -->
    <Transition enter-active-class="transition duration-200" enter-from-class="opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
      <div
        v-if="showModal"
        class="fixed inset-0 z-[60] flex items-end justify-center bg-slate-950/60 backdrop-blur-sm sm:items-center sm:p-6"
        @click.self="closeModal"
      >
        <div class="relative flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl">
          <div class="flex items-start justify-between gap-4 border-b border-slate-100 p-5 sm:p-6">
            <div>
              <h3 class="text-xl font-bold text-slate-900 sm:text-2xl">{{ selectedEvent?.event_name }}</h3>
              <p v-if="selectedEvent?.event_description" class="mt-1 text-sm text-slate-600">{{ selectedEvent?.event_description }}</p>
            </div>
            <button type="button" @click="closeModal" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600 transition hover:bg-slate-200" aria-label="Close">
              <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
          </div>

          <div class="overflow-y-auto p-5 sm:p-6">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
              <button
                v-for="(image, index) in parseImageUrls(selectedEvent?.image_url)"
                :key="index"
                type="button"
                class="group relative aspect-square overflow-hidden rounded-xl bg-slate-100"
                @click="openImageViewer(selectedEvent, index)"
              >
                <img
                  v-if="!failedImages.has(`/storage/${image}`)"
                  @error="failedImages.add(`/storage/${image}`)"
                  :src="`/storage/${image}`"
                  :alt="'Image from ' + selectedEvent?.event_name"
                  loading="lazy"
                  class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                />
              </button>
            </div>
          </div>
        </div>
      </div>
    </Transition>

    <!-- Image Viewer -->
    <div
      v-if="showImageViewer"
      class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/95"
      @click.self="closeImageViewer"
    >
      <button type="button" @click="closeImageViewer" class="absolute right-4 top-4 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20" aria-label="Close">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
      </button>

      <button type="button" @click.stop="previousImage" class="absolute left-2 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 sm:left-6 sm:h-12 sm:w-12" aria-label="Previous photo">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
      </button>
      <button type="button" @click.stop="nextImage" class="absolute right-2 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 sm:right-6 sm:h-12 sm:w-12" aria-label="Next photo">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
      </button>

      <img
        :src="`/storage/${parseImageUrls(selectedEvent?.image_url)[currentImageIndex]}`"
        :alt="selectedEvent?.event_name"
        class="max-h-[85vh] max-w-[calc(100%-7rem)] rounded-lg object-contain sm:max-w-[calc(100%-10rem)]"
      />

      <div class="absolute bottom-5 left-1/2 -translate-x-1/2 rounded-full bg-white/10 px-4 py-1.5 text-sm font-medium text-white">
        {{ currentImageIndex + 1 }} / {{ parseImageUrls(selectedEvent?.image_url).length }}
      </div>
    </div>

    <Footer />
  </div>
</template>
