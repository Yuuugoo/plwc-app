<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, HeartHandshake, Megaphone, Music } from 'lucide-vue-next';
import MembersLayout from '@/Layouts/MembersLayout.vue';
import AnnouncementCard from '@/Components/Members/AnnouncementCard.vue';
import EventRow from '@/Components/Members/EventRow.vue';
import WorshipFlow from '@/Components/Members/WorshipFlow.vue';
import { Avatar } from '@/Components/ui/avatar';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { formatDay } from '@/lib/dates';

defineProps({
    worship: { type: Object, default: null },
    announcements: { type: Array, default: () => [] },
    events: { type: Array, default: () => [] },
    newcomers: { type: Array, default: () => [] },
});

const page = usePage();
const firstName = computed(() => page.props.auth.user.name.split(' ')[0]);
</script>

<template>
    <MembersLayout title="Members">
        <div class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-widest text-primary">Welcome back</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-foreground sm:text-4xl">Hi, {{ firstName }}!</h1>
            <p class="mt-2 text-muted-foreground">Here's what's happening at PLWC this week.</p>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <!-- This week's worship -->
                <Card>
                    <CardHeader class="flex-row items-start justify-between gap-4 space-y-0">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white"><Music class="h-5 w-5" /></span>
                            <div>
                                <CardTitle>{{ worship?.is_upcoming ? 'This week\'s worship' : 'Latest worship flow' }}</CardTitle>
                                <p v-if="worship" class="mt-1 text-sm text-muted-foreground">
                                    {{ formatDay(worship.service_date, { weekday: 'long', month: 'long', day: 'numeric' }) }}
                                    <template v-if="worship.leader"> · Led by {{ worship.leader }}</template>
                                </p>
                            </div>
                        </div>
                        <Link v-if="worship" :href="route('members.worship.show', worship.id)" class="shrink-0 text-sm font-semibold text-primary hover:underline">Full flow</Link>
                    </CardHeader>
                    <CardContent>
                        <template v-if="worship">
                            <p v-if="worship.title" class="mb-3 rounded-lg bg-accent px-3 py-2 text-sm font-medium text-accent-foreground">Theme: {{ worship.title }}</p>
                            <WorshipFlow :items="worship.items" :ministries="worship.ministries" :limit="6" />
                        </template>
                        <p v-else class="rounded-lg border border-dashed border-border px-4 py-8 text-center text-sm text-muted-foreground">
                            The worship flow hasn't been posted yet. Check back soon!
                        </p>
                    </CardContent>
                </Card>

                <!-- Announcements -->
                <section>
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="flex items-center gap-2 text-lg font-semibold text-foreground"><Megaphone class="h-5 w-5 text-primary" /> Announcements</h2>
                        <Link v-if="announcements.length" :href="route('members.announcements')" class="text-sm font-semibold text-primary hover:underline">See all</Link>
                    </div>
                    <div v-if="announcements.length" class="space-y-3">
                        <AnnouncementCard v-for="item in announcements" :key="item.id" :announcement="item" compact />
                    </div>
                    <p v-else class="rounded-xl border border-dashed border-border bg-white px-4 py-8 text-center text-sm text-muted-foreground">No announcements right now.</p>
                </section>
            </div>

            <div class="space-y-6">
                <!-- Events -->
                <Card>
                    <CardHeader class="flex-row items-center justify-between space-y-0">
                        <CardTitle class="flex items-center gap-2"><CalendarDays class="h-5 w-5 text-primary" /> Upcoming</CardTitle>
                        <Link v-if="events.length" :href="route('members.events')" class="text-sm font-semibold text-primary hover:underline">Calendar</Link>
                    </CardHeader>
                    <CardContent>
                        <ul v-if="events.length" class="space-y-4">
                            <li v-for="event in events" :key="event.id"><EventRow :event="event" /></li>
                        </ul>
                        <p v-else class="text-sm text-muted-foreground">No upcoming events yet.</p>
                    </CardContent>
                </Card>

                <!-- Newcomers -->
                <Card>
                    <CardHeader class="flex-row items-center justify-between space-y-0">
                        <CardTitle class="flex items-center gap-2"><HeartHandshake class="h-5 w-5 text-primary" /> Say hello</CardTitle>
                        <Link v-if="newcomers.length" :href="route('members.newcomers')" class="text-sm font-semibold text-primary hover:underline">All</Link>
                    </CardHeader>
                    <CardContent>
                        <ul v-if="newcomers.length" class="space-y-3">
                            <li v-for="person in newcomers" :key="person.id" class="flex items-center gap-3">
                                <Avatar :src="person.avatar_url" :name="person.name" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-foreground">{{ person.name }}</p>
                                    <p class="truncate text-xs text-muted-foreground">{{ person.grade_level }}</p>
                                </div>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-muted-foreground">No newcomers to welcome right now.</p>
                        <Link v-if="newcomers.length" :href="route('members.newcomers')" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline">
                            Read their introductions <ArrowRight class="h-4 w-4" />
                        </Link>
                    </CardContent>
                </Card>
            </div>
        </div>
    </MembersLayout>
</template>
