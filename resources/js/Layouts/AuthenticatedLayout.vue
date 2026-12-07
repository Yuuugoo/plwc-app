<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronRight, ExternalLink, LogOut, Menu, UserRound } from 'lucide-vue-next';
import { Avatar } from '@/Components/ui/avatar';
import { Button } from '@/Components/ui/button';
import { ConfirmDialog } from '@/Components/ui/alert-dialog';
import {
    DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel,
    DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { Sheet, SheetContent, SheetDescription, SheetTitle } from '@/Components/ui/sheet';
import { Toaster, toast } from '@/Components/ui/sonner';
import AdminSidebar from '@/Components/Admin/AdminSidebar.vue';
import 'vue-sonner/style.css';

const props = defineProps({
    /** Page heading shown above the content. */
    title: { type: String, default: '' },
    description: { type: String, default: '' },
    /** [{ label, href? }] shown above the title. */
    breadcrumbs: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const roleLabel = computed(() => (user.value?.roles ?? [])
    .map((r) => r.replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()))
    .join(', ') || 'Member');

const mobileOpen = ref(false);
const stopListening = router.on('navigate', () => (mobileOpen.value = false));
onBeforeUnmount(stopListening);

// Server flash messages become toasts. The first one is shown after mount,
// once <Toaster> is listening; later ones arrive when props change in place.
const showFlash = (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
};
onMounted(() => setTimeout(() => showFlash(page.props.flash)));
watch(() => page.props.flash, showFlash, { deep: true });

const logout = () => router.post(route('logout'));
</script>

<template>
    <Head v-if="title" :title="title" />

    <div class="min-h-screen bg-slate-50">
        <!-- Desktop sidebar -->
        <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 lg:block print:!hidden">
            <AdminSidebar />
        </aside>

        <!-- Mobile sidebar -->
        <Sheet v-model:open="mobileOpen">
            <SheetContent side="left" class="border-sidebar-accent bg-sidebar p-0 text-sidebar-foreground">
                <SheetTitle class="sr-only">Navigation</SheetTitle>
                <SheetDescription class="sr-only">Admin site navigation</SheetDescription>
                <AdminSidebar />
            </SheetContent>
        </Sheet>

        <div class="flex min-h-screen min-w-0 flex-col lg:pl-64 print:!pl-0">
            <!-- Top bar -->
            <header class="sticky top-0 z-20 flex print:hidden h-16 items-center gap-3 border-b border-border bg-white/90 px-4 backdrop-blur sm:px-6">
                <Button variant="ghost" size="icon" class="-ml-1 lg:hidden" aria-label="Open navigation" @click="mobileOpen = true">
                    <Menu class="!size-5" />
                </Button>
                <Link :href="route('dashboard')" class="flex items-center gap-2 lg:hidden">
                    <img src="/images/plwc-logo.png" alt="PLWC" class="h-8 w-auto" />
                </Link>

                <div class="ml-auto flex items-center gap-2">
                    <Button as="a" :href="route('home')" variant="ghost" size="sm" class="hidden text-muted-foreground sm:inline-flex">
                        <ExternalLink /> View website
                    </Button>

                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <button type="button" class="flex items-center gap-2 rounded-full p-0.5 pr-2 transition hover:bg-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Account menu">
                                <Avatar :src="user.avatar_url" :name="user.name" class="h-9 w-9" />
                                <span class="hidden max-w-[10rem] truncate text-sm font-medium text-foreground sm:block">{{ user.name }}</span>
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent class="w-60">
                            <DropdownMenuLabel class="px-2.5 py-2">
                                <p class="truncate text-sm font-semibold text-foreground">{{ user.name }}</p>
                                <p class="truncate text-xs font-normal text-muted-foreground">{{ user.email }}</p>
                                <p class="mt-1 text-xs font-medium text-primary">{{ roleLabel }}</p>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator class="my-1" />
                            <DropdownMenuItem as-child>
                                <Link :href="route('profile.edit')"><UserRound /> My profile</Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem as-child class="sm:hidden">
                                <a :href="route('home')"><ExternalLink /> View website</a>
                            </DropdownMenuItem>
                            <DropdownMenuSeparator class="my-1" />
                            <DropdownMenuItem destructive @select="logout"><LogOut /> Log out</DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mx-auto w-full max-w-6xl">
                    <div v-if="title || $slots.actions" class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <nav v-if="breadcrumbs.length" aria-label="Breadcrumb" class="mb-1.5 flex flex-wrap items-center gap-1 text-sm text-muted-foreground">
                                <template v-for="(crumb, i) in breadcrumbs" :key="i">
                                    <Link v-if="crumb.href" :href="crumb.href" class="transition hover:text-foreground">{{ crumb.label }}</Link>
                                    <span v-else class="text-foreground">{{ crumb.label }}</span>
                                    <ChevronRight v-if="i < breadcrumbs.length - 1" class="h-3.5 w-3.5" />
                                </template>
                            </nav>
                            <h1 v-if="title" class="text-2xl font-bold tracking-tight text-foreground">{{ title }}</h1>
                            <p v-if="description" class="mt-1 text-sm text-muted-foreground">{{ description }}</p>
                        </div>
                        <div v-if="$slots.actions" class="flex shrink-0 flex-wrap gap-2">
                            <slot name="actions" />
                        </div>
                    </div>

                    <slot />
                </div>
            </main>
        </div>

        <ConfirmDialog />
        <Toaster position="top-right" rich-colors close-button />
    </div>
</template>
