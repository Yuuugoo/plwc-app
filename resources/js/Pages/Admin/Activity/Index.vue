<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { History, Search } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { Avatar } from '@/Components/ui/avatar';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';

const props = defineProps({
    logs: Object,
    filters: Object,
    areas: Array,
    people: Array,
});

const area = ref(props.filters.area);
const user = ref(props.filters.user);
const search = ref(props.filters.search);

const reload = () => router.get(route('admin.activity.index'), {
    area: area.value || undefined,
    user: user.value || undefined,
    search: search.value || undefined,
}, { preserveState: true, preserveScroll: true, replace: true });

watch([area, user], reload);
let timer;
watch(search, () => { clearTimeout(timer); timer = setTimeout(reload, 300); });

const filtered = computed(() => !!(props.filters.area || props.filters.user || props.filters.search));
const clear = () => { area.value = ''; user.value = ''; search.value = ''; };

const areaLabel = (key) => props.areas.find((a) => a.key === key)?.label ?? key;

// Warnings stand out: failed or blocked sign-ins, deletions, revoked access.
const tone = (action) => {
    if (['sign_in_failed', 'locked_out', 'sign_in_blocked'].includes(action)) return 'warning';
    if (['deleted', 'rejected', 'avatar_removed'].includes(action)) return 'destructive';
    if (['approved', 'created', 'requested'].includes(action)) return 'success';
    return 'secondary';
};

// Group entries by day (in the viewer's time zone), newest first.
const dayKey = (iso) => new Date(iso).toDateString();
const dayLabel = (iso) => {
    const d = new Date(iso);
    const today = new Date();
    const yesterday = new Date(); yesterday.setDate(today.getDate() - 1);
    if (d.toDateString() === today.toDateString()) return 'Today';
    if (d.toDateString() === yesterday.toDateString()) return 'Yesterday';
    return d.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
};
const time = (iso) => new Date(iso).toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
const full = (iso) => new Date(iso).toLocaleString(undefined, { dateStyle: 'full', timeStyle: 'medium' });

const days = computed(() => {
    const groups = [];
    for (const log of props.logs.data) {
        const key = dayKey(log.at);
        if (groups.at(-1)?.key !== key) groups.push({ key, label: dayLabel(log.at), items: [] });
        groups.at(-1).items.push(log);
    }
    return groups;
});
</script>

<template>
    <AuthenticatedLayout title="Activity log" description="Who did what, and when. Only you, the Super Admin, can see this page.">
        <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-[12rem_14rem_1fr_auto]">
            <NativeSelect v-model="area" aria-label="Filter by area">
                <option value="">Everything</option>
                <option v-for="a in areas" :key="a.key" :value="a.key">{{ a.label }}</option>
            </NativeSelect>
            <NativeSelect v-model="user" aria-label="Filter by person">
                <option value="">Everyone</option>
                <option v-for="p in people" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
            </NativeSelect>
            <div class="relative sm:col-span-2 lg:col-span-1">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input v-model="search" type="search" placeholder="Search what happened, a name or an IP address…" class="pl-9" aria-label="Search the activity log" />
            </div>
            <Button v-if="filtered" variant="ghost" @click="clear">Clear filters</Button>
        </div>

        <div v-if="logs.data.length" class="space-y-6">
            <section v-for="day in days" :key="day.key">
                <h2 class="mb-2 text-sm font-semibold text-muted-foreground">{{ day.label }}</h2>
                <Card class="divide-y divide-border overflow-hidden">
                    <div v-for="log in day.items" :key="log.id" class="flex gap-3 px-4 py-3 sm:px-5">
                        <Avatar :src="log.avatar_url" :name="log.user || '?'" class="h-9 w-9" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-foreground">
                                <span class="font-semibold">{{ log.user || 'Someone not signed in' }}</span>
                                <span v-if="log.user && !log.user_id" class="text-muted-foreground"> (account deleted)</span>
                                <span class="text-muted-foreground"> · </span>{{ log.description }}
                            </p>
                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
                                <Badge :variant="tone(log.action)">{{ areaLabel(log.area) }}</Badge>
                                <time :datetime="log.at" :title="full(log.at)">{{ time(log.at) }}</time>
                                <span v-if="log.ip" title="Internet address the action came from">· {{ log.ip }}</span>
                            </div>
                        </div>
                    </div>
                </Card>
            </section>
        </div>

        <Card v-else class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent text-primary"><History class="h-6 w-6" /></span>
            <p class="mt-4 font-semibold text-foreground">{{ filtered ? 'Nothing matches these filters' : 'No activity yet' }}</p>
            <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                {{ filtered
                    ? 'Try a different area, person or search.'
                    : 'Sign-ins, account changes and every edit to announcements, events, minutes, the budget and the website will be listed here.' }}
            </p>
        </Card>

        <Pagination :paginator="logs" class="mt-6" />
    </AuthenticatedLayout>
</template>
