<script setup>
import { cn } from '@/lib/utils';

// A styled native <select>: best keyboard and mobile behaviour for simple lists.
const props = defineProps({ class: { type: null, default: undefined } });
const model = defineModel({ type: [String, Number], default: '' });
</script>

<template>
    <select
        v-model="model"
        :class="cn('flex h-10 w-full rounded-lg border border-input bg-background py-2 pl-3 pr-9 text-sm text-foreground shadow-sm focus:border-ring focus:outline-none focus:ring-2 focus:ring-ring/20 disabled:cursor-not-allowed disabled:opacity-50', props.class)"
    >
        <slot />
    </select>
</template>
