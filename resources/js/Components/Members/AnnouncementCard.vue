<script setup>
import { Pin } from 'lucide-vue-next';
import { formatDateTime } from '@/lib/dates';
import { Avatar } from '@/Components/ui/avatar';

defineProps({
    announcement: { type: Object, required: true },
    /** Clamp long text (used on the home page). */
    compact: { type: Boolean, default: false },
});
</script>

<template>
    <article :class="['rounded-xl border bg-white p-5', announcement.is_pinned ? 'border-amber-200 bg-amber-50/40' : 'border-border']">
        <div class="flex items-start justify-between gap-3">
            <h3 class="font-semibold leading-snug text-foreground">{{ announcement.title }}</h3>
            <span v-if="announcement.is_pinned" class="inline-flex shrink-0 items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">
                <Pin class="h-3 w-3" /> Pinned
            </span>
        </div>
        <div class="mt-1.5 flex items-center gap-2 text-xs text-muted-foreground">
            <Avatar v-if="announcement.author" :src="announcement.author_avatar" :name="announcement.author" class="h-6 w-6 [&_span]:text-[10px]" />
            <span>
                <template v-if="announcement.author"><span class="font-medium text-foreground/80">{{ announcement.author }}</span> · </template>
                {{ formatDateTime(announcement.published_at, { month: 'long', day: 'numeric', year: 'numeric' }) }}
            </span>
        </div>
        <!-- Plain text only (no HTML), line breaks kept. -->
        <p :class="['mt-3 whitespace-pre-line text-sm leading-relaxed text-foreground/90', compact && 'line-clamp-4']">{{ announcement.body }}</p>
    </article>
</template>
