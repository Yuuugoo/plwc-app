<template>
    <aside
        id="logo-sidebar"
        class="fixed top-0 left-0 z-40 hidden h-screen w-64 border-r border-slate-200 bg-white pt-8 sm:block"
        aria-label="Sidebar"
    >
        <div class="px-6 pb-4">
            <Link :href="route('home')" class="mb-6 flex items-center justify-center">
                <ApplicationLogo class="block h-10 w-auto fill-current text-gray-800 lg:h-20" />
            </Link>
        </div>

        <nav class="h-full overflow-y-auto px-4">
            <ul class="space-y-1 text-sm font-medium">
                <li v-for="item in visibleItems" :key="item.route">
                    <Link
                        :href="route(item.route)"
                        class="flex items-center justify-between rounded-xl px-4 py-2.5 transition"
                        :class="route().current(item.match ?? item.route)
                            ? 'bg-indigo-600 text-white shadow-sm'
                            : 'text-slate-700 hover:bg-slate-100'"
                    >
                        <span>{{ item.label }}</span>
                        <span
                            v-if="item.badge"
                            class="rounded-full px-2 py-0.5 text-xs font-semibold"
                            :class="route().current(item.match ?? item.route) ? 'bg-white text-indigo-700' : 'bg-amber-100 text-amber-800'"
                        >{{ item.badge }}</span>
                    </Link>
                </li>
            </ul>
        </nav>
    </aside>
</template>

<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { adminNavItems } from '@/Support/adminNav';

const page = usePage();
const visibleItems = computed(() => adminNavItems(page.props.auth));
</script>
