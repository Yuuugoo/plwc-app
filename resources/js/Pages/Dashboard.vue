<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, CalendarPlus, Camera, HeartHandshake, ImagePlus, Images, Megaphone, Music, NotebookPen, UserCheck, UserPlus, Users, Wallet } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Avatar } from '@/Components/ui/avatar';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { formatDay } from '@/lib/dates';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const firstName = computed(() => user.value.name.split(' ')[0]);
const has = (key) => props.stats[key] !== undefined;
const can = computed(() => page.props.auth.can);

const greeting = computed(() => {
    const hour = new Date().getHours();
    return hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
});

const statCards = computed(() => [
    has('pendingUsers') && { label: 'Pending requests', value: props.stats.pendingUsers, icon: UserPlus, href: route('admin.users.index'), tone: props.stats.pendingUsers ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600' },
    has('approvedUsers') && { label: 'Approved accounts', value: props.stats.approvedUsers, icon: Users, href: route('admin.users.index', { status: 'approved' }), tone: 'bg-emerald-100 text-emerald-700' },
    has('albums') && { label: 'Gallery albums', value: props.stats.albums, icon: Images, href: route('admin.gallery.index'), tone: 'bg-indigo-100 text-indigo-700' },
    has('photos') && { label: 'Photos', value: props.stats.photos, icon: Camera, href: route('admin.gallery.index'), tone: 'bg-sky-100 text-sky-700' },
    has('newcomers') && { label: 'Newcomers', value: props.stats.newcomers, icon: HeartHandshake, href: route('admin.newcomers.index'), tone: 'bg-rose-100 text-rose-700' },
    has('liveAnnouncements') && { label: 'Live announcements', value: props.stats.liveAnnouncements, icon: Megaphone, href: route('admin.announcements.index'), tone: 'bg-violet-100 text-violet-700' },
    has('upcomingEvents') && { label: 'Upcoming events', value: props.stats.upcomingEvents, icon: CalendarDays, href: route('admin.events.index'), tone: 'bg-teal-100 text-teal-700' },
    has('minutesToReview') && { label: 'Minutes to review', value: props.stats.minutesToReview, icon: NotebookPen, href: route('admin.minutes.index', { status: 'needs_review' }), tone: props.stats.minutesToReview ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600' },
    has('budget') && {
        label: `${props.stats.budget.year} budget`,
        value: !props.stats.budget.exists ? 'Not started' : props.stats.budget.status === 'approved' ? 'Approved' : 'Needs review',
        icon: Wallet,
        href: props.stats.budget.exists ? route('admin.budget.show', props.stats.budget.year) : route('admin.budget.index'),
        tone: props.stats.budget.status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700',
    },
].filter(Boolean));

const quickActions = computed(() => [
    can.value['write notes'] && { label: 'Write meeting minutes', href: route('admin.minutes.create'), icon: NotebookPen },
    can.value['review notes'] && props.stats.minutesToReview && { label: `Review minutes (${props.stats.minutesToReview})`, href: route('admin.minutes.index', { status: 'needs_review' }), icon: NotebookPen },
    has('budget') && (props.stats.budget.exists || can.value['edit budget']) && { label: props.stats.budget.exists ? `Open the ${props.stats.budget.year} budget` : `Start the ${props.stats.budget.year} budget`, href: props.stats.budget.exists ? route('admin.budget.show', props.stats.budget.year) : route('admin.budget.index'), icon: Wallet },
    has('nextWorship') && (props.stats.nextWorship
        ? { label: `Edit worship flow (${formatDay(props.stats.nextWorship.date)})`, href: route('admin.worship.edit', props.stats.nextWorship.id), icon: Music }
        : { label: "Post this week's worship flow", href: route('admin.worship.create'), icon: Music }),
    has('liveAnnouncements') && { label: 'Post an announcement', href: route('admin.announcements.create'), icon: Megaphone },
    has('upcomingEvents') && { label: 'Add an event', href: route('admin.events.create'), icon: CalendarPlus },
    has('albums') && { label: 'New gallery album', href: route('admin.gallery.create'), icon: ImagePlus },
    has('newcomers') && { label: 'Add a newcomer', href: route('admin.newcomers.create'), icon: HeartHandshake },
    has('pendingUsers') && { label: 'Review account requests', href: route('admin.users.index'), icon: UserCheck },
].filter(Boolean));
</script>

<template>
    <AuthenticatedLayout title="Dashboard">
        <div class="space-y-6">
            <!-- Welcome -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-indigo-600 to-sky-500 p-6 text-white shadow-sm sm:p-8">
                <div class="relative max-w-xl">
                    <p class="text-sm font-medium text-indigo-100">{{ greeting }},</p>
                    <h2 class="mt-1 text-2xl font-bold sm:text-3xl">{{ firstName }}</h2>
                    <p class="mt-2 text-indigo-100">
                        <template v-if="statCards.length">Here's what's happening at PLWC.</template>
                        <template v-else>Tools for your role will appear here as they're added.</template>
                    </p>
                    <Button v-if="!statCards.length" as-child variant="secondary" class="mt-5">
                        <Link :href="route('members.home')">Go to the members area <ArrowRight /></Link>
                    </Button>
                </div>
                <svg class="pointer-events-none absolute -right-10 -top-10 h-56 w-56 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true"><circle cx="100" cy="100" r="100" /></svg>
            </div>

            <!-- Stats -->
            <div v-if="statCards.length" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <Link v-for="card in statCards" :key="card.label" :href="card.href" class="group">
                    <Card class="h-full p-4 transition group-hover:border-primary/40 group-hover:shadow-md sm:p-5">
                        <span :class="['flex h-10 w-10 items-center justify-center rounded-lg', card.tone]">
                            <component :is="card.icon" class="h-5 w-5" />
                        </span>
                        <p :class="['mt-4 font-bold text-foreground', typeof card.value === 'string' ? 'text-lg sm:text-xl' : 'text-2xl sm:text-3xl']">{{ card.value }}</p>
                        <p class="mt-0.5 text-sm text-muted-foreground">{{ card.label }}</p>
                    </Card>
                </Link>
            </div>

            <div v-if="statCards.length" class="grid gap-6 lg:grid-cols-3">
                <!-- Recent requests -->
                <Card v-if="has('recentRequests')" class="lg:col-span-2">
                    <CardHeader class="flex-row items-start justify-between gap-4 space-y-0">
                        <div class="space-y-1.5">
                            <CardTitle>Account requests</CardTitle>
                            <CardDescription>People waiting for approval to sign in.</CardDescription>
                        </div>
                        <Button as-child variant="outline" size="sm">
                            <Link :href="route('admin.users.index')">Review all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <ul v-if="stats.recentRequests.length" class="divide-y divide-border">
                            <li v-for="req in stats.recentRequests" :key="req.id" class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                                <Avatar :src="req.avatar_url" :name="req.name" class="h-9 w-9" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-foreground">{{ req.name }}</p>
                                    <p class="truncate text-xs text-muted-foreground">{{ req.email }} · {{ req.created_at }}</p>
                                    <p v-if="req.request_note" class="mt-1 line-clamp-2 text-xs italic text-muted-foreground">&ldquo;{{ req.request_note }}&rdquo;</p>
                                </div>
                            </li>
                        </ul>
                        <div v-else class="rounded-lg border border-dashed border-border px-4 py-8 text-center">
                            <UserCheck class="mx-auto h-6 w-6 text-muted-foreground" />
                            <p class="mt-2 text-sm text-muted-foreground">You're all caught up. No pending requests.</p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Quick actions -->
                <Card :class="has('recentRequests') ? '' : 'lg:col-span-3'">
                    <CardHeader>
                        <CardTitle>Quick actions</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-2">
                        <Link
                            v-for="action in quickActions"
                            :key="action.label"
                            :href="action.href"
                            class="group flex items-center gap-3 rounded-lg border border-border px-3 py-3 text-sm font-medium text-foreground transition hover:border-primary/40 hover:bg-accent"
                        >
                            <component :is="action.icon" class="h-4 w-4 text-primary" />
                            <span class="flex-1">{{ action.label }}</span>
                            <ArrowRight class="h-4 w-4 text-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-primary" />
                        </Link>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
