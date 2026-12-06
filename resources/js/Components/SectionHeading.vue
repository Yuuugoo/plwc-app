<script setup>
defineProps({
    eyebrow: { type: String, default: '' },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    align: { type: String, default: 'center' }, // 'center' | 'left'
    dark: { type: Boolean, default: false },
});
</script>

<template>
    <div :class="align === 'center' ? 'mx-auto max-w-2xl text-center' : 'max-w-2xl'">
        <p v-if="eyebrow" class="text-sm font-semibold uppercase tracking-[0.2em]" :class="dark ? 'text-indigo-200' : 'text-indigo-600'">
            {{ eyebrow }}
        </p>
        <h2 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl" :class="dark ? 'text-white' : 'text-slate-900'">
            {{ title }}
        </h2>
        <p v-if="description" class="mt-4 text-base leading-relaxed sm:text-lg" :class="dark ? 'text-indigo-100' : 'text-slate-600'">
            {{ description }}
        </p>
    </div>
</template>
