<script setup>
import { DialogClose, DialogContent, DialogOverlay, DialogPortal } from 'reka-ui';
import { X } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

// A dialog that slides in from the edge of the screen (used for the mobile menu).
defineOptions({ inheritAttrs: false });
const props = defineProps({
    side: { type: String, default: 'left' },
    class: { type: null, default: undefined },
});
const sides = {
    left: 'inset-y-0 left-0 h-full w-[18rem] max-w-[85vw] border-r data-[state=closed]:slide-out-to-left data-[state=open]:slide-in-from-left',
    right: 'inset-y-0 right-0 h-full w-[22rem] max-w-[90vw] border-l data-[state=closed]:slide-out-to-right data-[state=open]:slide-in-from-right',
};
</script>

<template>
    <DialogPortal>
        <DialogOverlay class="fixed inset-0 z-50 bg-slate-950/50 data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0" />
        <DialogContent
            v-bind="$attrs"
            :class="cn('fixed z-50 flex flex-col border-border shadow-xl transition ease-in-out data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:duration-200 data-[state=open]:duration-300', sides[side], props.class)"
        >
            <slot />
            <DialogClose class="absolute right-3 top-3 rounded-md p-1.5 opacity-80 transition hover:bg-white/10 hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                <X class="h-5 w-5" />
                <span class="sr-only">Close</span>
            </DialogClose>
        </DialogContent>
    </DialogPortal>
</template>
