<script setup>
import { Link, router } from '@inertiajs/vue3';
import { CalendarDays, EllipsisVertical, Globe, Lock, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EventRow from '@/Components/Members/EventRow.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { confirm } from '@/Components/ui/alert-dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

defineProps({ events: Object, when: String });

const destroy = async (event) => {
    if (await confirm({ title: `Delete "${event.title}"?`, confirmText: 'Delete', destructive: true })) {
        router.delete(route('admin.events.destroy', event.id), { preserveScroll: true });
    }
};
</script>

<template>
    <AuthenticatedLayout title="Events" description="The church calendar shown in the members area.">
        <template #actions>
            <Button as-child><Link :href="route('admin.events.create')"><Plus /> New event</Link></Button>
        </template>

        <nav class="mb-5 flex gap-1" aria-label="Filter events">
            <Link
                v-for="tab in [{ key: 'upcoming', label: 'Upcoming' }, { key: 'past', label: 'Past' }]"
                :key="tab.key"
                :href="route('admin.events.index', tab.key === 'past' ? { when: 'past' } : {})"
                :aria-current="when === tab.key ? 'page' : undefined"
                :class="cn('rounded-full px-4 py-2 text-sm font-semibold transition', when === tab.key ? 'bg-primary text-primary-foreground' : 'border border-border bg-white text-foreground hover:bg-accent')"
            >{{ tab.label }}</Link>
        </nav>

        <Card v-if="events.data.length" class="divide-y divide-border overflow-hidden">
            <div v-for="event in events.data" :key="event.id" class="flex items-start gap-3 p-4 sm:p-5">
                <div class="min-w-0 flex-1"><EventRow :event="event" /></div>
                <Badge :variant="event.is_public ? 'success' : 'secondary'" class="mt-1 hidden shrink-0 sm:inline-flex">
                    <Globe v-if="event.is_public" class="h-3 w-3" /><Lock v-else class="h-3 w-3" />
                    {{ event.is_public ? 'Public' : 'Members' }}
                </Badge>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost" size="icon" class="h-8 w-8 shrink-0" :aria-label="`Actions for ${event.title}`"><EllipsisVertical /></Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="min-w-[10rem]">
                        <DropdownMenuItem as-child><Link :href="route('admin.events.edit', event.id)"><Pencil /> Edit</Link></DropdownMenuItem>
                        <DropdownMenuItem destructive @select="destroy(event)"><Trash2 /> Delete</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </Card>
        <Card v-else class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent text-primary"><CalendarDays class="h-6 w-6" /></span>
            <p class="mt-4 font-semibold text-foreground">{{ when === 'past' ? 'No past events' : 'No upcoming events' }}</p>
            <Button v-if="when !== 'past'" as-child class="mt-5"><Link :href="route('admin.events.create')"><Plus /> New event</Link></Button>
        </Card>

        <Pagination :paginator="events" class="mt-6" />
    </AuthenticatedLayout>
</template>
