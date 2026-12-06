<script setup>
import { DropdownMenuItem } from 'reka-ui';
import { cn } from '@/lib/utils';

const props = defineProps({
    class: { type: null, default: undefined },
    asChild: { type: Boolean, default: false },
    destructive: { type: Boolean, default: false },
});
</script>

<template>
    <DropdownMenuItem
        :as-child="asChild"
        :class="cn('relative flex w-full cursor-pointer select-none items-center gap-2 rounded-md px-2.5 py-2 text-sm outline-none transition-colors data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-50 [&_svg]:size-4 [&_svg]:shrink-0', destructive && 'text-destructive data-[highlighted]:bg-red-50 data-[highlighted]:text-destructive', props.class)"
    >
        <slot />
    </DropdownMenuItem>
</template>
