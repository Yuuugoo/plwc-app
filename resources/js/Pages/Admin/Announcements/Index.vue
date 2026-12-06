<script setup>
import { Link, router } from '@inertiajs/vue3';
import { EllipsisVertical, Megaphone, Pencil, Pin, Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { confirm } from '@/Components/ui/alert-dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';
import { formatDateTime } from '@/lib/dates';

defineProps({ announcements: Object });

const status = {
    live: { label: 'Live', variant: 'success' },
    scheduled: { label: 'Scheduled', variant: 'info' },
    draft: { label: 'Draft', variant: 'secondary' },
    expired: { label: 'Expired', variant: 'outline' },
};

const destroy = async (item) => {
    if (await confirm({ title: `Delete "${item.title}"?`, description: 'Members will no longer see it.', confirmText: 'Delete', destructive: true })) {
        router.delete(route('admin.announcements.destroy', item.id), { preserveScroll: true });
    }
};
</script>

<template>
    <AuthenticatedLayout title="Announcements" description="News and reminders shown in the members area.">
        <template #actions>
            <Button as-child><Link :href="route('admin.announcements.create')"><Plus /> New announcement</Link></Button>
        </template>

        <Card v-if="announcements.data.length" class="divide-y divide-border overflow-hidden">
            <div v-for="item in announcements.data" :key="item.id" class="flex items-start gap-4 p-4 sm:p-5">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <Link :href="route('admin.announcements.edit', item.id)" class="font-semibold text-foreground hover:text-primary">{{ item.title }}</Link>
                        <Badge :variant="status[item.status].variant">{{ status[item.status].label }}</Badge>
                        <Badge v-if="item.is_pinned" variant="warning"><Pin class="h-3 w-3" /> Pinned</Badge>
                    </div>
                    <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">{{ item.body }}</p>
                    <p class="mt-1.5 text-xs text-muted-foreground">
                        <template v-if="item.status === 'draft'">Not published</template>
                        <template v-else-if="item.status === 'scheduled'">Publishes {{ formatDateTime(item.published_at) }}</template>
                        <template v-else>Published {{ formatDateTime(item.published_at) }}</template>
                        <template v-if="item.expires_at"> · {{ item.status === 'expired' ? 'Hidden since' : 'Hides' }} {{ formatDateTime(item.expires_at) }}</template>
                        <template v-if="item.author"> · by {{ item.author }}</template>
                    </p>
                </div>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost" size="icon" class="h-8 w-8 shrink-0" :aria-label="`Actions for ${item.title}`"><EllipsisVertical /></Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="min-w-[10rem]">
                        <DropdownMenuItem as-child><Link :href="route('admin.announcements.edit', item.id)"><Pencil /> Edit</Link></DropdownMenuItem>
                        <DropdownMenuItem destructive @select="destroy(item)"><Trash2 /> Delete</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </Card>
        <Card v-else class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent text-primary"><Megaphone class="h-6 w-6" /></span>
            <p class="mt-4 font-semibold text-foreground">No announcements yet</p>
            <p class="mt-1 text-sm text-muted-foreground">Post news or reminders for members.</p>
            <Button as-child class="mt-5"><Link :href="route('admin.announcements.create')"><Plus /> New announcement</Link></Button>
        </Card>

        <Pagination :paginator="announcements" class="mt-6" />
    </AuthenticatedLayout>
</template>
