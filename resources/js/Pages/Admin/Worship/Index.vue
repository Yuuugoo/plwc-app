<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Copy, EllipsisVertical, ImageDown, Music, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { confirm } from '@/Components/ui/alert-dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';
import { dateBadge, formatDay } from '@/lib/dates';

defineProps({ services: Object });

const destroy = async (service) => {
    const ok = await confirm({
        title: `Delete the ${formatDay(service.service_date, { month: 'long', day: 'numeric' })} worship flow?`,
        confirmText: 'Delete',
        destructive: true,
    });
    if (ok) router.delete(route('admin.worship.destroy', service.id), { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout title="Worship flow" description="Order of service and ministry announcement for each Sunday. Members see them, and you can save both as PNG to post.">
        <template #actions>
            <Button as-child><Link :href="route('admin.worship.create')"><Plus /> New service</Link></Button>
        </template>

        <Card v-if="services.data.length" class="divide-y divide-border overflow-hidden">
            <div v-for="service in services.data" :key="service.id" class="flex items-center gap-4 p-4 sm:p-5">
                <div class="flex w-14 shrink-0 flex-col items-center rounded-xl bg-accent py-2 text-accent-foreground">
                    <span class="text-[11px] font-bold">{{ dateBadge(service.service_date).month }}</span>
                    <span class="text-xl font-bold leading-none">{{ dateBadge(service.service_date).day }}</span>
                    <span class="text-[11px]">{{ dateBadge(service.service_date).weekday }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <Link :href="route('admin.worship.edit', service.id)" class="font-semibold text-foreground hover:text-primary">
                            {{ service.title || 'Worship service' }}
                        </Link>
                        <Badge v-if="service.is_upcoming" variant="success">Upcoming</Badge>
                    </div>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        {{ service.item_count }} items · {{ service.song_count }} {{ service.song_count === 1 ? 'song' : 'songs' }} · {{ service.ministry_count }} ministry roles
                        <template v-if="service.leader"> · Led by {{ service.leader }}</template>
                    </p>
                </div>
                <Button as-child variant="outline" size="sm" class="hidden sm:inline-flex">
                    <Link :href="route('admin.worship.poster', service.id)"><ImageDown /> Save as PNG</Link>
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost" size="icon" class="h-8 w-8 shrink-0" aria-label="More actions"><EllipsisVertical /></Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="min-w-[12rem]">
                        <DropdownMenuItem as-child><Link :href="route('admin.worship.edit', service.id)"><Pencil /> Edit</Link></DropdownMenuItem>
                        <DropdownMenuItem as-child><Link :href="route('admin.worship.poster', service.id)"><ImageDown /> Save as PNG</Link></DropdownMenuItem>
                        <DropdownMenuItem as-child><Link :href="route('admin.worship.create', { from: service.id })"><Copy /> Use as template</Link></DropdownMenuItem>
                        <DropdownMenuItem destructive @select="destroy(service)"><Trash2 /> Delete</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </Card>
        <Card v-else class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent text-primary"><Music class="h-6 w-6" /></span>
            <p class="mt-4 font-semibold text-foreground">No worship flows yet</p>
            <p class="mt-1 text-sm text-muted-foreground">Post this Sunday's songs and order of service for members.</p>
            <Button as-child class="mt-5"><Link :href="route('admin.worship.create')"><Plus /> New service</Link></Button>
        </Card>

        <Pagination :paginator="services" class="mt-6" />
    </AuthenticatedLayout>
</template>
