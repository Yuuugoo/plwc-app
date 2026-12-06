<script setup>
import { computed } from 'vue';
import { CalendarDays } from 'lucide-vue-next';
import MembersLayout from '@/Layouts/MembersLayout.vue';
import EventRow from '@/Components/Members/EventRow.vue';
import { formatDateTime } from '@/lib/dates';

const props = defineProps({ events: Array });

// Group by month: [{ label: 'December 2026', events: [...] }]
const months = computed(() => {
    const groups = [];
    for (const event of props.events) {
        const label = formatDateTime(event.starts_at, { month: 'long', year: 'numeric' });
        const group = groups.at(-1);
        if (group?.label === label) group.events.push(event);
        else groups.push({ label, events: [event] });
    }
    return groups;
});
</script>

<template>
    <MembersLayout title="Events" narrow>
        <h1 class="text-3xl font-bold tracking-tight text-foreground">Events</h1>
        <p class="mt-2 text-muted-foreground">What's coming up at PLWC.</p>

        <div v-if="months.length" class="mt-8 space-y-10">
            <section v-for="month in months" :key="month.label">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-widest text-muted-foreground">{{ month.label }}</h2>
                <ul class="space-y-3">
                    <li v-for="event in month.events" :key="event.id" class="rounded-xl border border-border bg-white p-4 sm:p-5">
                        <EventRow :event="event" show-description />
                    </li>
                </ul>
            </section>
        </div>
        <div v-else class="mt-8 rounded-xl border border-dashed border-border bg-white px-6 py-16 text-center">
            <CalendarDays class="mx-auto h-8 w-8 text-muted-foreground" />
            <p class="mt-3 font-medium text-foreground">No upcoming events</p>
            <p class="mt-1 text-sm text-muted-foreground">Events added by church leaders will appear here.</p>
        </div>
    </MembersLayout>
</template>
