<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

/** Renders a Laravel paginator (the `links` array) as page buttons. */
defineProps({ paginator: { type: Object, required: true } });

const label = (link, index, total) => {
    if (index === 0) return 'prev';
    if (index === total - 1) return 'next';
    return link.label;
};
</script>

<template>
    <nav v-if="paginator.last_page > 1" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted-foreground">
            Showing {{ paginator.from }}–{{ paginator.to }} of {{ paginator.total }}
        </p>
        <div class="flex flex-wrap gap-1">
            <template v-for="(link, i) in paginator.links" :key="i">
                <component
                    :is="link.url ? Link : 'span'"
                    :href="link.url ?? undefined"
                    preserve-scroll
                    :aria-current="link.active ? 'page' : undefined"
                    :aria-label="i === 0 ? 'Previous page' : i === paginator.links.length - 1 ? 'Next page' : undefined"
                    :class="cn(
                        'inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-3 text-sm font-medium transition',
                        link.active ? 'bg-primary text-primary-foreground' : 'border border-border bg-white text-foreground hover:bg-accent',
                        !link.url && 'pointer-events-none opacity-40',
                    )"
                >
                    <ChevronLeft v-if="label(link, i, paginator.links.length) === 'prev'" class="h-4 w-4" />
                    <ChevronRight v-else-if="label(link, i, paginator.links.length) === 'next'" class="h-4 w-4" />
                    <template v-else>{{ link.label }}</template>
                </component>
            </template>
        </div>
    </nav>
</template>
