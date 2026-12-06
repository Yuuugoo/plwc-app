<script setup>
import { AvatarFallback, AvatarImage, AvatarRoot } from 'reka-ui';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps({
    src: { type: String, default: null },
    name: { type: String, default: '' },
    class: { type: null, default: undefined },
});

const initials = computed(() => props.name
    .split(/\s+/).filter(Boolean).slice(0, 2)
    .map((part) => part[0].toUpperCase()).join('') || '?');
</script>

<template>
    <AvatarRoot :class="cn('relative flex h-10 w-10 shrink-0 overflow-hidden rounded-full', props.class)">
        <AvatarImage v-if="src" :src="src" :alt="name" class="aspect-square h-full w-full object-cover" />
        <AvatarFallback class="flex h-full w-full items-center justify-center rounded-full bg-accent text-sm font-semibold text-accent-foreground">
            {{ initials }}
        </AvatarFallback>
    </AvatarRoot>
</template>
