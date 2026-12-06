<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Camera, EllipsisVertical, ImageOff, Images, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { confirm } from '@/Components/ui/alert-dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';

const props = defineProps({
    albums: Object,
    filters: Object,
});

const search = ref(props.filters.search ?? '');
let timer;
watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => router.get(route('admin.gallery.index'), { search: value || undefined }, { preserveState: true, replace: true }), 300);
});

const failedCovers = ref(new Set());

const destroy = async (album) => {
    const ok = await confirm({
        title: `Delete "${album.name}"?`,
        description: `This permanently removes the album and its ${album.image_count} ${album.image_count === 1 ? 'photo' : 'photos'} from the website.`,
        confirmText: 'Delete album',
        destructive: true,
    });
    if (ok) router.delete(route('admin.gallery.destroy', album.id), { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout title="Gallery" description="Photo albums shown on the public Gallery page.">
        <template #actions>
            <Button as-child>
                <Link :href="route('admin.gallery.create')"><Plus /> New album</Link>
            </Button>
        </template>

        <div class="mb-5 relative max-w-sm">
            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input v-model="search" type="search" placeholder="Search albums…" class="pl-9" aria-label="Search albums" />
        </div>

        <div v-if="albums.data.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card v-for="album in albums.data" :key="album.id" class="group overflow-hidden">
                <Link :href="route('admin.gallery.edit', album.id)" class="relative block aspect-[4/3] bg-muted">
                    <img
                        v-if="album.cover_url && !failedCovers.has(album.id)"
                        :src="album.cover_url"
                        :alt="album.name"
                        loading="lazy"
                        class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]"
                        @error="failedCovers.add(album.id)"
                    />
                    <div v-else class="flex h-full w-full flex-col items-center justify-center gap-2 text-muted-foreground">
                        <ImageOff class="h-8 w-8" />
                        <span class="text-xs">{{ album.image_count ? 'Cover image missing' : 'No photos yet' }}</span>
                    </div>
                    <span class="absolute bottom-2 left-2 inline-flex items-center gap-1 rounded-full bg-black/60 px-2.5 py-1 text-xs font-medium text-white backdrop-blur">
                        <Camera class="h-3.5 w-3.5" /> {{ album.image_count }}
                    </span>
                </Link>
                <div class="flex items-start gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <Link :href="route('admin.gallery.edit', album.id)" class="block truncate font-semibold text-foreground hover:text-primary">{{ album.name }}</Link>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                            <Badge v-if="album.type" variant="info">{{ album.type }}</Badge>
                            <span class="text-xs text-muted-foreground">{{ album.created_at }}</span>
                        </div>
                    </div>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button variant="ghost" size="icon" class="-mr-2 h-8 w-8" :aria-label="`Actions for ${album.name}`"><EllipsisVertical /></Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent class="min-w-[10rem]">
                            <DropdownMenuItem as-child>
                                <Link :href="route('admin.gallery.edit', album.id)"><Pencil /> Edit</Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem destructive @select="destroy(album)"><Trash2 /> Delete</DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </Card>
        </div>

        <Card v-else class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent text-primary"><Images class="h-6 w-6" /></span>
            <p class="mt-4 font-semibold text-foreground">{{ filters.search ? 'No albums match your search' : 'No albums yet' }}</p>
            <p class="mt-1 text-sm text-muted-foreground">{{ filters.search ? 'Try a different name or type.' : 'Create your first album to show photos on the website.' }}</p>
            <Button v-if="!filters.search" as-child class="mt-5">
                <Link :href="route('admin.gallery.create')"><Plus /> New album</Link>
            </Button>
        </Card>

        <Pagination :paginator="albums" class="mt-6" />
    </AuthenticatedLayout>
</template>
