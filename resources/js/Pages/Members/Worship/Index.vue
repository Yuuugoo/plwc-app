<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Music } from 'lucide-vue-next';
import MembersLayout from '@/Layouts/MembersLayout.vue';
import WorshipFlow from '@/Components/Members/WorshipFlow.vue';
import MinistryList from '@/Components/Members/MinistryList.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { Badge } from '@/Components/ui/badge';
import { dateBadge, formatDay } from '@/lib/dates';

defineProps({
    current: { type: Object, default: null },
    services: Object,
});
</script>

<template>
    <MembersLayout title="Worship flow" narrow>
        <h1 class="text-3xl font-bold tracking-tight text-foreground">Worship flow</h1>
        <p class="mt-2 text-muted-foreground">Songs and order of service, so you can prepare your heart and practise.</p>

        <section v-if="current" class="mt-8 overflow-hidden rounded-2xl border border-border bg-white">
            <div class="bg-gradient-to-br from-indigo-600 to-sky-500 px-5 py-5 text-white sm:px-6">
                <p class="text-xs font-semibold uppercase tracking-widest text-indigo-100">{{ current.is_upcoming ? 'This week' : 'Most recent' }}</p>
                <p class="mt-1 text-xl font-bold">{{ formatDay(current.service_date, { weekday: 'long', month: 'long', day: 'numeric' }) }}</p>
                <p v-if="current.title || current.leader" class="mt-1 text-sm text-indigo-100">
                    <template v-if="current.title">{{ current.title }}</template>
                    <template v-if="current.title && current.leader"> · </template>
                    <template v-if="current.leader">Led by {{ current.leader }}</template>
                </p>
            </div>
            <div class="p-3 sm:p-4">
                <WorshipFlow :items="current.items" class="p-2" />
                <p v-if="current.notes" class="mx-2 mt-3 whitespace-pre-line rounded-lg bg-muted px-3 py-2 text-sm text-foreground/90">{{ current.notes }}</p>
            </div>
            <div v-if="current.ministries.length || current.ministry_blocks.length" class="border-t border-border p-4 sm:p-5">
                <h2 class="mb-2 text-lg font-bold text-foreground">Ministry announcement</h2>
                <MinistryList :ministries="current.ministries" :blocks="current.ministry_blocks" />
            </div>
        </section>
        <div v-else class="mt-8 rounded-xl border border-dashed border-border bg-white px-6 py-16 text-center">
            <Music class="mx-auto h-8 w-8 text-muted-foreground" />
            <p class="mt-3 font-medium text-foreground">No worship flow posted yet</p>
        </div>

        <section v-if="services.data.length > 1 || services.last_page > 1" class="mt-10">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-widest text-muted-foreground">All services</h2>
            <ul class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-white">
                <li v-for="service in services.data" :key="service.id">
                    <Link :href="route('members.worship.show', service.id)" class="flex items-center gap-4 px-4 py-3 transition hover:bg-muted/60">
                        <div class="flex w-12 shrink-0 flex-col items-center rounded-lg bg-accent py-1.5 text-accent-foreground">
                            <span class="text-[10px] font-bold">{{ dateBadge(service.service_date).month }}</span>
                            <span class="text-lg font-bold leading-none">{{ dateBadge(service.service_date).day }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 font-medium text-foreground">
                                <span class="truncate">{{ service.title || formatDay(service.service_date, { weekday: 'long' }) + ' service' }}</span>
                                <Badge v-if="service.is_current" variant="info">Current</Badge>
                            </p>
                            <p class="truncate text-sm text-muted-foreground">{{ service.songs.join(' · ') || 'No songs listed' }}</p>
                        </div>
                        <ChevronRight class="h-4 w-4 shrink-0 text-muted-foreground" />
                    </Link>
                </li>
            </ul>
            <Pagination :paginator="services" class="mt-6" />
        </section>
    </MembersLayout>
</template>
