<script setup>
import { computed, onMounted, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CalendarDays, ExternalLink, HeartHandshake, House, LayoutDashboard, LogOut, Megaphone, Music, UserRound } from 'lucide-vue-next';
import { Avatar } from '@/Components/ui/avatar';
import { ConfirmDialog } from '@/Components/ui/alert-dialog';
import {
    DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel,
    DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { Toaster, toast } from '@/Components/ui/sonner';
import { cn } from '@/lib/utils';
import 'vue-sonner/style.css';

defineProps({
    title: { type: String, default: '' },
    /** Narrower content column for reading pages. */
    narrow: { type: Boolean, default: false },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const canAdmin = computed(() => !!page.props.auth.can?.['access admin']);

const nav = [
    { label: 'Home', short: 'Home', route: 'members.home', match: 'members.home', icon: House },
    { label: 'Worship flow', short: 'Worship', route: 'members.worship', match: 'members.worship*', icon: Music },
    { label: 'Announcements', short: 'News', route: 'members.announcements', match: 'members.announcements', icon: Megaphone },
    { label: 'Events', short: 'Events', route: 'members.events', match: 'members.events', icon: CalendarDays },
    { label: 'Newcomers', short: 'Newcomers', route: 'members.newcomers', match: 'members.newcomers', icon: HeartHandshake },
];
const isActive = (item) => route().current(item.match);

// Flash messages → toasts (see AuthenticatedLayout for why the first waits for mount).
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

    <div class="min-h-screen bg-slate-50 pb-20 md:pb-0">
        <header class="sticky top-0 z-30 border-b border-border bg-white/90 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-6xl items-center gap-6 px-4 sm:px-6">
                <Link :href="route('members.home')" class="flex shrink-0 items-center gap-2.5">
                    <img src="/images/plwc-logo.png" alt="PLWC" class="h-9 w-auto" />
                    <span class="hidden text-sm font-semibold text-foreground sm:block">Members</span>
                </Link>

                <nav class="hidden flex-1 items-center gap-1 md:flex" aria-label="Members">
                    <Link
                        v-for="item in nav"
                        :key="item.route"
                        :href="route(item.route)"
                        :aria-current="isActive(item) ? 'page' : undefined"
                        :class="cn(
                            'rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                            isActive(item) ? 'bg-accent text-accent-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                        )"
                    >{{ item.label }}</Link>
                </nav>

                <div class="ml-auto flex items-center gap-2">
                    <Link
                        v-if="canAdmin"
                        :href="route('dashboard')"
                        class="hidden items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-sm font-medium text-foreground transition hover:bg-muted sm:inline-flex"
                    >
                        <LayoutDashboard class="h-4 w-4" /> Admin
                    </Link>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <button type="button" class="rounded-full p-0.5 transition hover:ring-4 hover:ring-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Account menu">
                                <Avatar :src="user.avatar_url" :name="user.name" class="h-9 w-9" />
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent class="w-60">
                            <DropdownMenuLabel class="px-2.5 py-2">
                                <p class="truncate text-sm font-semibold text-foreground">{{ user.name }}</p>
                                <p class="truncate text-xs font-normal text-muted-foreground">{{ user.email }}</p>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator class="my-1" />
                            <DropdownMenuItem as-child>
                                <Link :href="route('profile.edit')"><UserRound /> My profile</Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem v-if="canAdmin" as-child>
                                <Link :href="route('dashboard')"><LayoutDashboard /> Admin site</Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem as-child>
                                <a :href="route('home')"><ExternalLink /> Church website</a>
                            </DropdownMenuItem>
                            <DropdownMenuSeparator class="my-1" />
                            <DropdownMenuItem destructive @select="logout"><LogOut /> Log out</DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </header>

        <main :class="cn('mx-auto w-full px-4 py-6 sm:px-6 lg:py-10', narrow ? 'max-w-3xl' : 'max-w-6xl')">
            <slot />
        </main>

        <!-- Bottom tab bar on phones -->
        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-white/95 backdrop-blur md:hidden" aria-label="Members">
            <ul class="mx-auto grid max-w-md grid-cols-5 pb-[env(safe-area-inset-bottom)]">
                <li v-for="item in nav" :key="item.route">
                    <Link
                        :href="route(item.route)"
                        :aria-current="isActive(item) ? 'page' : undefined"
                        :class="cn('flex flex-col items-center gap-1 py-2.5 text-[11px] font-medium transition-colors', isActive(item) ? 'text-primary' : 'text-muted-foreground')"
                    >
                        <component :is="item.icon" :class="cn('h-5 w-5', isActive(item) && 'stroke-[2.5]')" />
                        {{ item.short }}
                    </Link>
                </li>
            </ul>
        </nav>

        <ConfirmDialog />
        <Toaster position="top-center" rich-colors close-button />
    </div>
</template>
