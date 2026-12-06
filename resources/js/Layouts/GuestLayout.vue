<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <div class="flex min-h-screen bg-white">
        <!-- Photo panel (large screens) -->
        <div class="relative hidden w-1/2 overflow-hidden lg:block">
            <img src="/images/login_bg.jpg" alt="" class="absolute inset-0 h-full w-full object-cover object-center" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/25 to-slate-900/10"></div>
            <div class="relative flex h-full flex-col justify-between p-12 text-white">
                <Link href="/" class="inline-flex w-max rounded-2xl bg-white p-3 shadow-lg">
                    <img src="/images/plwc-logo.png" alt="PLWC" class="h-12 w-auto" />
                </Link>
                <figure class="max-w-md">
                    <blockquote class="text-2xl font-semibold leading-snug">
                        &ldquo;For where two or three gather in my name, there am I with them.&rdquo;
                    </blockquote>
                    <figcaption class="mt-3 text-sm font-semibold uppercase tracking-widest text-indigo-200">Matthew 18:20</figcaption>
                </figure>
            </div>
        </div>

        <!-- Form panel -->
        <div class="flex w-full flex-col bg-cloud-bg bg-cover bg-center lg:w-1/2 lg:bg-none">
            <div class="flex items-center justify-between px-6 py-5 sm:px-10">
                <Link href="/" class="lg:invisible">
                    <img src="/images/plwc-logo.png" alt="PLWC" class="h-10 w-auto" />
                </Link>
                <Link href="/" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 transition hover:text-indigo-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12" /></svg>
                    Back to website
                </Link>
            </div>

            <main class="flex flex-1 items-center justify-center px-4 pb-12 sm:px-10">
                <div class="w-full max-w-md rounded-3xl bg-white/95 p-6 shadow-xl shadow-slate-900/5 ring-1 ring-slate-900/5 backdrop-blur sm:p-10 lg:bg-white lg:p-0 lg:shadow-none lg:ring-0">
                    <div v-if="title" class="mb-8">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ title }}</h1>
                        <p v-if="subtitle" class="mt-2 text-slate-600">{{ subtitle }}</p>
                    </div>
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
