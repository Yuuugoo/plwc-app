<script setup>
import { ExternalLink } from 'lucide-vue-next';
import { itemStyle } from '@/Support/worship';

/** Numbered order of service. */
defineProps({
    items: { type: Array, required: true },
    /** Show at most this many items (0 = all). */
    limit: { type: Number, default: 0 },
});
</script>

<template>
    <ol class="relative space-y-1">
        <li
            v-for="(item, index) in limit ? items.slice(0, limit) : items"
            :key="index"
            class="flex items-start gap-3 rounded-lg px-2 py-2.5 transition hover:bg-muted/60"
        >
            <span :class="['flex h-9 w-9 shrink-0 items-center justify-center rounded-lg', itemStyle(item.type).tone]">
                <component :is="itemStyle(item.type).icon" class="h-[18px] w-[18px]" />
            </span>
            <div class="min-w-0 flex-1 pt-0.5">
                <p class="font-medium leading-snug text-foreground">{{ item.title }}</p>
                <p v-if="item.detail" class="text-sm text-muted-foreground">{{ item.detail }}</p>
            </div>
            <a
                v-if="item.link"
                :href="item.link"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-0.5 inline-flex shrink-0 items-center gap-1 rounded-md px-2 py-1 text-xs font-semibold text-primary transition hover:bg-accent"
                :aria-label="`Open link for ${item.title}`"
            >
                Open <ExternalLink class="h-3.5 w-3.5" />
            </a>
        </li>
    </ol>
    <p v-if="limit && items.length > limit" class="mt-2 px-2 text-sm text-muted-foreground">+ {{ items.length - limit }} more</p>
</template>
