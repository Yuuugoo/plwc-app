<script setup>
import { cn } from '@/lib/utils';
import { badgeVariants } from '.';

const props = defineProps({
    variant: { type: String, default: undefined },
    class: { type: null, default: undefined },
});
</script>

<template>
    <span :class="cn(badgeVariants({ variant }), props.class)"><slot /></span>
</template>
