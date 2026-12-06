<script setup>
import { DropdownMenuContent, DropdownMenuPortal } from 'reka-ui';
import { cn } from '@/lib/utils';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    class: { type: null, default: undefined },
    align: { type: String, default: 'end' },
    sideOffset: { type: Number, default: 6 },
});
</script>

<template>
    <DropdownMenuPortal>
        <DropdownMenuContent
            v-bind="$attrs"
            :align="align"
            :side-offset="sideOffset"
            :class="cn('z-50 min-w-[12rem] overflow-hidden rounded-lg border border-border bg-popover p-1 text-popover-foreground shadow-lg data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95', props.class)"
        >
            <slot />
        </DropdownMenuContent>
    </DropdownMenuPortal>
</template>
