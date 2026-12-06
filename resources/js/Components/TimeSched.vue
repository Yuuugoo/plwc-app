<script setup>
const items = [
    { title: 'landing.sched.item1', time: 'landing.sched.item1.time', place: 'landing.sched.item1.place' },
    { title: 'landing.sched.item2', time: 'landing.sched.item2.time', place: 'landing.sched.item2.place' },
];
</script>

<template>
    <div class="h-full overflow-hidden rounded-3xl bg-white shadow-xl shadow-slate-900/5 ring-1 ring-slate-900/5">
        <div class="grid h-full md:grid-cols-5">
            <!-- Photo -->
            <div class="relative h-56 md:col-span-2 md:h-full md:min-h-[20rem]">
                <img
                    src="/images/worship1_bg.webp"
                    alt="Worship service at Philippine Lake-Wood Church"
                    class="absolute inset-0 h-full w-full object-cover"
                    loading="lazy"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-900/70 via-slate-900/10 to-transparent"></div>
                <p class="absolute inset-x-0 bottom-0 p-5 text-sm font-medium text-white">
                    {{ $t('landing.sched.image-span') }}
                </p>
            </div>

            <!-- Schedule -->
            <div class="p-6 sm:p-8 md:col-span-3 lg:p-10">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                    <h3 class="text-xl font-bold text-slate-900 sm:text-2xl">{{ $t('landing.sched.title') }}</h3>
                </div>

                <ul class="mt-8 space-y-4">
                    <li
                        v-for="item in items"
                        :key="item.title"
                        class="rounded-2xl border border-slate-100 bg-slate-50/70 p-5 transition hover:border-indigo-100 hover:bg-indigo-50/40"
                    >
                        <h4 class="text-lg font-semibold text-slate-900">{{ $t(item.title) }}</h4>
                        <div class="mt-3 flex flex-col gap-2 text-sm text-slate-600 sm:flex-row sm:flex-wrap sm:gap-x-6">
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-4 w-4 shrink-0 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                {{ $t(item.time) }}
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-4 w-4 shrink-0 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                {{ $t(item.place) }}
                            </span>
                        </div>
                    </li>
                </ul>

                <!-- <button class="mt-8 w-full bg-blue-700 hover:bg-indigo-700 text-white font-semibold py-3 px-6 rounded-lg transition duration-300 ease-in-out transform hover:-translate-y-0.5">
                    {{ $t('landing.sched.button') }}
                </button> -->
            </div>
        </div>
    </div>
</template>
