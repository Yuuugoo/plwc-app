<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ExternalLink, Users } from 'lucide-vue-next';
import { adminNavGroups } from '@/Support/adminNav';
import { cn } from '@/lib/utils';

const page = usePage();
const groups = computed(() => adminNavGroups(page.props.auth));
const isActive = (item) => route().current(item.match ?? item.route);
</script>

<template>
    <div class="flex h-full flex-col bg-sidebar text-sidebar-foreground">
        <Link :href="route('dashboard')" class="flex h-16 shrink-0 items-center gap-3 px-5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white p-1">
                <img src="/images/plwc-logo.png" alt="" class="h-full w-auto" />
            </span>
            <span class="leading-tight">
                <span class="block text-sm font-semibold text-white">PLWC Admin</span>
                <span class="block text-xs text-sidebar-foreground/80">Church management</span>
            </span>
        </Link>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4" aria-label="Admin">
            <div v-for="group in groups" :key="group.label">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-sidebar-foreground/60">{{ group.label }}</p>
                <ul class="space-y-0.5">
                    <li v-for="item in group.items" :key="item.route">
                        <Link
                            :href="route(item.route)"
                            :aria-current="isActive(item) ? 'page' : undefined"
                            :class="cn(
                                'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                isActive(item)
                                    ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                    : 'hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                            )"
                        >
                            <component :is="item.icon" :class="cn('h-[18px] w-[18px] shrink-0', isActive(item) ? 'text-indigo-300' : 'text-sidebar-foreground/70 group-hover:text-sidebar-accent-foreground')" />
                            <span class="flex-1">{{ item.label }}</span>
                            <span v-if="item.badge" class="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-slate-900">{{ item.badge }}</span>
                        </Link>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="space-y-0.5 border-t border-sidebar-accent p-3">
            <Link :href="route('members.home')" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground">
                <Users class="h-[18px] w-[18px] text-sidebar-foreground/70" />
                Members area
            </Link>
            <a :href="route('home')" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground">
                <ExternalLink class="h-[18px] w-[18px] text-sidebar-foreground/70" />
                View website
            </a>
        </div>
    </div>
</template>
