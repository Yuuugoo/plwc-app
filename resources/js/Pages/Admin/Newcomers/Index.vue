<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { EllipsisVertical, Eye, HeartHandshake, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { Avatar } from '@/Components/ui/avatar';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { confirm } from '@/Components/ui/alert-dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';

const props = defineProps({
    newcomers: Object,
    filters: Object,
});

const search = ref(props.filters.search ?? '');
let timer;
watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => router.get(route('admin.newcomers.index'), { search: value || undefined }, { preserveState: true, replace: true }), 300);
});

const destroy = async (person) => {
    const ok = await confirm({
        title: `Remove ${person.name}?`,
        description: 'They will no longer appear on the members-only Newcomers page. Their photo will be deleted.',
        confirmText: 'Remove',
        destructive: true,
    });
    if (ok) router.delete(route('admin.newcomers.destroy', person.id), { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout title="Newcomers" description="Introduce new friends to signed-in members. This list is never shown publicly.">
        <template #actions>
            <Button as-child variant="outline">
                <Link :href="route('members.newcomers')"><Eye /> View as member</Link>
            </Button>
            <Button as-child>
                <Link :href="route('admin.newcomers.create')"><Plus /> Add newcomer</Link>
            </Button>
        </template>

        <div class="relative mb-5 max-w-sm">
            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input v-model="search" type="search" placeholder="Search by name…" class="pl-9" aria-label="Search newcomers" />
        </div>

        <Card v-if="newcomers.data.length" class="divide-y divide-border overflow-hidden">
            <div v-for="person in newcomers.data" :key="person.id" class="flex items-start gap-4 p-4 sm:items-center sm:p-5">
                <Avatar :src="person.avatar_url" :name="person.name" class="h-12 w-12" />
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <Link :href="route('admin.newcomers.edit', person.id)" class="font-semibold text-foreground hover:text-primary">{{ person.name }}</Link>
                        <Badge variant="info">{{ person.grade_level }}</Badge>
                    </div>
                    <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">{{ person.introduction_content }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">Added {{ person.created_at }}</p>
                </div>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost" size="icon" class="h-8 w-8 shrink-0" :aria-label="`Actions for ${person.name}`"><EllipsisVertical /></Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="min-w-[10rem]">
                        <DropdownMenuItem as-child>
                            <Link :href="route('admin.newcomers.edit', person.id)"><Pencil /> Edit</Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem destructive @select="destroy(person)"><Trash2 /> Remove</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </Card>

        <Card v-else class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent text-primary"><HeartHandshake class="h-6 w-6" /></span>
            <p class="mt-4 font-semibold text-foreground">{{ filters.search ? 'No one matches your search' : 'No newcomers yet' }}</p>
            <p class="mt-1 text-sm text-muted-foreground">{{ filters.search ? 'Try a different name.' : 'Add someone new so members can welcome them.' }}</p>
            <Button v-if="!filters.search" as-child class="mt-5">
                <Link :href="route('admin.newcomers.create')"><Plus /> Add newcomer</Link>
            </Button>
        </Card>

        <Pagination :paginator="newcomers" class="mt-6" />
    </AuthenticatedLayout>
</template>
