<script setup>
// Shared header for inner pages (About, Mission & Vision, History, Events, Gallery).
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>

<template>
    <section class="relative isolate overflow-hidden bg-cloud-bg bg-cover bg-center bg-no-repeat">
        <!-- fade into the page below -->
        <div class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-32 bg-gradient-to-b from-transparent to-white"></div>

        <div class="mx-auto max-w-4xl px-6 pb-16 pt-32 text-center sm:pb-20 sm:pt-40 lg:pb-24 lg:pt-44">
            <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                {{ title }}
            </h1>
            <p v-if="description" class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg">
                {{ description }}
            </p>
            <div v-if="$slots.default" class="mt-8">
                <slot />
            </div>
        </div>
    </section>
</template>
