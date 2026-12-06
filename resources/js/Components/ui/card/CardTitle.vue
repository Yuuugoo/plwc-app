<script setup>
import { cn } from '@/lib/utils';

const props = defineProps({ class: { type: null, default: undefined } });
</script>

<template>
    <h3 :class="cn('text-base font-semibold leading-tight tracking-tight', props.class)"><slot /></h3>
</template>
