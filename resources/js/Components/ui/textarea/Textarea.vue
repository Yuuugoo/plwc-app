<script setup>
import { cn } from '@/lib/utils';

const props = defineProps({ class: { type: null, default: undefined } });
const model = defineModel({ type: String, default: '' });
</script>

<template>
    <textarea
        v-model="model"
        :class="cn('flex min-h-[90px] w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground shadow-sm placeholder:text-muted-foreground focus:border-ring focus:outline-none focus:ring-2 focus:ring-ring/20 disabled:cursor-not-allowed disabled:opacity-50', props.class)"
    />
</template>
