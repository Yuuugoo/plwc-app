<script setup>
import { Clock, MapPin } from 'lucide-vue-next';
import { dateBadge, formatRange } from '@/lib/dates';

defineProps({
    event: { type: Object, required: true },
    showDescription: { type: Boolean, default: false },
});
</script>

<template>
    <div class="flex gap-4">
        <div class="flex w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-accent py-2 text-accent-foreground">
            <span class="text-[11px] font-bold tracking-wide">{{ dateBadge(event.starts_at).month }}</span>
            <span class="text-xl font-bold leading-none">{{ dateBadge(event.starts_at).day }}</span>
            <span class="mt-0.5 text-[11px]">{{ dateBadge(event.starts_at).weekday }}</span>
        </div>
        <div class="min-w-0 flex-1">
            <p class="font-semibold leading-snug text-foreground">{{ event.title }}</p>
            <p class="mt-1 flex items-center gap-1.5 text-sm text-muted-foreground">
                <Clock class="h-3.5 w-3.5 shrink-0" /> {{ formatRange(event.starts_at, event.ends_at) }}
            </p>
            <p v-if="event.location" class="mt-0.5 flex items-center gap-1.5 text-sm text-muted-foreground">
                <MapPin class="h-3.5 w-3.5 shrink-0" /> {{ event.location }}
            </p>
            <p v-if="showDescription && event.description" class="mt-2 whitespace-pre-line text-sm text-foreground/90">{{ event.description }}</p>
        </div>
    </div>
</template>
