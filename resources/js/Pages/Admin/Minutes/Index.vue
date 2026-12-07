<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronRight, ListTodo, MapPin, NotebookPen, Plus, Search } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ApprovalBadge from '@/Components/Admin/ApprovalBadge.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { dateBadge } from '@/lib/dates';
import { cn } from '@/lib/utils';

const props = defineProps({ minutes: Object, filters: Object, needsReviewCount: Number });

const canWrite = computed(() => !!usePage().props.auth.can['write notes']);

// Empty-page wording: reviewers (president / VP) can't create minutes, so tell them what to expect.
const emptyTitle = computed(() => {
    if (props.filters.search) return 'No minutes match';
    if (props.filters.status === 'needs_review') return canWrite.value ? 'Nothing waiting for approval' : 'Nothing waiting for your review';
    if (props.filters.status === 'approved') return 'No approved minutes yet';
    return 'No meeting minutes yet';
});
const emptyText = computed(() => {
    if (props.filters.search) return 'Try a different search.';
    if (canWrite.value) {
        return props.filters.status === 'all'
            ? 'Write up a meeting. The president or vice president reviews and approves it.'
            : '';
    }
    return props.filters.status === 'approved'
        ? 'Minutes appear here once you or the vice president approve them.'
        : "When the secretary writes up a meeting, it appears here for you to review and approve. You'll see a count in the menu when something is waiting.";
});

const search = ref(props.filters.search);
let timer;
watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => router.get(route('admin.minutes.index'), { search: value || undefined, status: props.filters.status === 'all' ? undefined : props.filters.status }, { preserveState: true, preserveScroll: true, replace: true }), 300);
});

const tabs = computed(() => [
    { key: 'all', label: 'All' },
    { key: 'needs_review', label: 'Needs review', count: props.needsReviewCount },
    { key: 'approved', label: 'Approved' },
]);
const tabHref = (key) => route('admin.minutes.index', { status: key === 'all' ? undefined : key, search: props.filters.search || undefined });
</script>

<template>
    <AuthenticatedLayout title="Meeting minutes" description="Written by the secretary, approved by the president or vice president.">
        <template v-if="canWrite" #actions>
            <Button as-child><Link :href="route('admin.minutes.create')"><Plus /> New minutes</Link></Button>
        </template>

        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav class="flex gap-1 overflow-x-auto" aria-label="Filter minutes">
                <Link
                    v-for="tab in tabs"
                    :key="tab.key"
                    :href="tabHref(tab.key)"
                    preserve-scroll
                    :aria-current="filters.status === tab.key ? 'page' : undefined"
                    :class="cn('inline-flex shrink-0 items-center gap-1.5 rounded-full px-4 py-2 text-sm font-semibold transition', filters.status === tab.key ? 'bg-primary text-primary-foreground' : 'border border-border bg-white text-foreground hover:bg-accent')"
                >
                    {{ tab.label }}
                    <span v-if="tab.count" :class="cn('rounded-full px-1.5 text-xs', filters.status === tab.key ? 'bg-white/20' : 'bg-amber-100 text-amber-800')">{{ tab.count }}</span>
                </Link>
            </nav>
            <div class="relative sm:w-72">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input v-model="search" type="search" placeholder="Search minutes…" class="pl-9" aria-label="Search minutes" />
            </div>
        </div>

        <Card v-if="minutes.data.length" class="divide-y divide-border overflow-hidden">
            <Link v-for="m in minutes.data" :key="m.id" :href="route('admin.minutes.show', m.id)" class="group flex items-center gap-4 p-4 transition hover:bg-slate-50 sm:p-5">
                <div class="flex w-14 shrink-0 flex-col items-center rounded-xl bg-accent py-2 text-accent-foreground">
                    <span class="text-[11px] font-bold">{{ dateBadge(m.meeting_date).month }}</span>
                    <span class="text-xl font-bold leading-none">{{ dateBadge(m.meeting_date).day }}</span>
                    <span class="text-[11px]">{{ m.meeting_date.slice(0, 4) }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold text-foreground group-hover:text-primary">{{ m.title }}</p>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                        <ApprovalBadge :status="m.status" />
                        <span v-if="m.location" class="inline-flex items-center gap-1"><MapPin class="h-3.5 w-3.5" />{{ m.location }}</span>
                        <span v-if="m.open_actions" class="inline-flex items-center gap-1"><ListTodo class="h-3.5 w-3.5" />{{ m.open_actions }} open {{ m.open_actions === 1 ? 'task' : 'tasks' }}</span>
                    </div>
                </div>
                <ChevronRight class="h-5 w-5 shrink-0 text-muted-foreground transition group-hover:translate-x-0.5" />
            </Link>
        </Card>
        <Card v-else class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent text-primary"><NotebookPen class="h-6 w-6" /></span>
            <p class="mt-4 font-semibold text-foreground">{{ emptyTitle }}</p>
            <p v-if="emptyText" class="mt-1 max-w-sm text-sm text-muted-foreground">{{ emptyText }}</p>
            <Button v-if="canWrite && !filters.search && filters.status === 'all'" as-child class="mt-5"><Link :href="route('admin.minutes.create')"><Plus /> New minutes</Link></Button>
        </Card>

        <Pagination :paginator="minutes" class="mt-6" />
    </AuthenticatedLayout>
</template>
