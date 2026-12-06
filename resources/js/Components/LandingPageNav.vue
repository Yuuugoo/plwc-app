<template>
<nav 
        class="fixed w-full z-50 transition-all duration-300 py-2 lg:py-3"
        :class="[
            isScrolled 
                ? 'bg-white/90 backdrop-blur-md shadow-md shadow-slate-900/5' 
                : 'bg-transparent hover:bg-white/80 hover:backdrop-blur-md'
        ]"
    >
        <div class="w-full px-4 sm:px-6 lg:px-10">
            <div class="flex justify-between h-16">
                <!-- Logo Section -->
                <div class="flex items-center">
                    <Link href="/" class="flex items-center space-x-2">
                        <ApplicationLogo class="h-12 lg:h-14 w-auto"/>
                        <img src="/images/plwc_logo_black.png" class="h-10 w-auto hidden lg-laptop:block" alt="PLWC LOGO" />
                    </Link>
                </div>

                <div class="hidden md:flex flex-1 items-center justify-center space-x-7">
                    <Link
                        :href="route('home')"
                        :active="route().current('home')"
                        class="nav-link"
                        :class="{ 'text-indigo-600': route().current('home') }"
                    >
                        {{ $t('navigation.home') }}
                    </Link>

                    <div 
                        class="relative"
                        @mouseenter="openAboutSubnav"
                        @mouseleave="closeAboutSubnav"
                    >
                        <Link :href="route('about')" :active="route().current('about')" class="flex text-base font-semibold text-slate-700 hover:text-indigo-600 transition-colors items-center space-x-1" :class="{ 'text-indigo-600': route().current('about') || route().current('about.mission-vision') || route().current('about.history') }">
                            <span>{{ $t('navigation.about') }}</span>
                            <svg 
                                class="w-4 h-4 transition-transform duration-200"
                                :class="{ 'rotate-180': showAboutSubnav }"
                                fill="none" 
                                stroke="currentColor" 
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </Link>
                        <Transition
                            enter-active-class="transition duration-200 ease-out"
                            enter-from-class="transform scale-95 opacity-0"
                            enter-to-class="transform scale-100 opacity-100"
                            leave-active-class="transition duration-200 ease-in"
                            leave-from-class="transform scale-100 opacity-100"
                            leave-to-class="transform scale-95 opacity-0"
                        >
                            <div v-show="showAboutSubnav" class="absolute left-0 mt-3 py-2 w-56 bg-white rounded-xl shadow-xl ring-1 ring-slate-900/5 z-20">
                                <Link 
                                    :href="route('about.mission-vision')" 
                                    class="block px-4 py-2 text-base font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-600"
                                >
                                    {{ $t('navigation.about.mission-vision') }}
                                </Link>
                                <Link 
                                    :href="route('about.history')" 
                                    class="block px-4 py-2 text-base font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-600"
                                >
                                    {{ $t('navigation.about.history') }}
                                </Link>
                            </div>
                        </Transition>
                    </div>

                    <!-- Church Groupings hidden for now (desktop). Remove this comment wrapper to restore.
                    <div 
                        class="relative"
                        @mouseenter="openGroupSubnav"
                        @mouseleave="closeGroupSubnav"
                    >
                        <Link :href="route('group')" 
                            :active="route().current('group')" 
                            class="flex items-center space-x-1 text-lg font-semibold"
                            :class="{ 
                                'text-indigo-600': 
                                    route().current('group') || 
                                    route().current('group.highschool.1styear') || 
                                    route().current('group.2ndyear.3rdyear') || 
                                    route().current('group.4thyear') || 
                                    route().current('group.youth') || 
                                    route().current('group.parents')
                            }"
                        >
                            <span>{{ $t('navigation.groups') }}</span>
                            <svg 
                                class="w-4 h-4 transition-transform duration-200"
                                :class="{ 'rotate-180': showGroupSubnav }"
                                fill="none" 
                                stroke="currentColor" 
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </Link>
                        <Transition
                            enter-active-class="transition duration-200 ease-out"
                            enter-from-class="transform scale-95 opacity-0"
                            enter-to-class="transform scale-100 opacity-100"
                            leave-active-class="transition duration-200 ease-in"
                            leave-from-class="transform scale-100 opacity-100"
                            leave-to-class="transform scale-95 opacity-0"
                        >
                            <div v-show="showGroupSubnav" class="absolute left-0 mt-2 py-2 w-64 bg-white rounded-md shadow-xl z-20">
                                <Link 
                                    v-for="link in groupLinks"
                                    :key="link.route"
                                    :href="route(link.route)"
                                    class="block px-4 py-2 text-base font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-600"
                                >
                                    {{ $t(link.text) }}
                                </Link>
                            </div>
                        </Transition>
                    </div>
                    -->

                    <Link 
                        :href="route('event')" 
                        :active="route().current('event')"
                        class="nav-link"
                        :class="{ 'text-indigo-600': route().current('event') }"
                    >
                        {{ $t('navigation.events') }}
                    </Link>

                    <Link 
                        :href="route('gallery')" 
                        :active="route().current('gallery')"
                        class="nav-link"
                        :class="{ 'text-indigo-600': route().current('gallery') }"
                    >
                        {{ $t('navigation.gallery') }}
                    </Link>

                    <!-- Auth Buttons -->
                </div>

                <!-- Far right: account button (Dashboard / Members area / Member login) and language -->
                <div class="hidden md:flex items-center gap-1">
                    <Link :href="accountLink.href" class="btn-primary">
                        <component :is="accountLink.icon" class="h-4 w-4" />
                        {{ accountLink.label }}
                    </Link>
                    <DropdownFlowbite />
                </div>

                <!-- Mobile Menu Button -->
                <button 
                    @click="isMobileMenuOpen = !isMobileMenuOpen"
                    class="md:hidden rounded-lg p-2 hover:bg-gray-100 focus:outline-none"
                >
                    <svg 
                        class="h-6 w-6" 
                        fill="none" 
                        stroke="currentColor" 
                        viewBox="0 0 24 24"
                    >
                        <path 
                            v-if="!isMobileMenuOpen" 
                            stroke-linecap="round" 
                            stroke-linejoin="round" 
                            stroke-width="2" 
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                        <path 
                            v-else 
                            stroke-linecap="round" 
                            stroke-linejoin="round" 
                            stroke-width="2" 
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div 
            v-show="isMobileMenuOpen"
            class="md:hidden mx-2 mt-2 bg-white shadow-xl ring-1 ring-slate-900/5 rounded-2xl"
        >
            <div class="px-2 pt-2 pb-3 space-y-1">
                <NavLink 
                    :href="route('home')"
                    :active="route().current('home')"
                    class="mobile-nav-link"
                >
                {{ $t('navigation.home') }}
                </NavLink>

                <div class="space-y-2">
                    <button 
                        @click="toggleDropdown('mobileAbout')"
                        class="mobile-nav-link w-full text-left !flex justify-between items-center"
                    >
                        <span> {{ $t('navigation.about') }}</span>
                        <svg 
                            class="w-4 h-4 transition-transform duration-200"
                            :class="{ 'rotate-180': activeDropdown === 'mobileAbout' }"
                            fill="none" 
                            stroke="currentColor" 
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div 
                        v-show="activeDropdown === 'mobileAbout'"
                        class="pl-4 space-y-2"
                    >
                        <Link 
                            :href="route('about')"
                            class="mobile-nav-link"
                        >
                        {{ $t('navigation.about-mobile') }}
                        </Link>
                        <Link 
                            :href="route('about.mission-vision')"
                            class="mobile-nav-link"
                        >
                        {{ $t('navigation.about.mission-vision') }}
                        </Link>
                        <Link 
                            :href="route('about.history')"
                            class="mobile-nav-link"
                        >
                        {{ $t('navigation.about.history') }}
                        </Link>
                    </div>
                </div>

                <!-- Mobile Groups Menu -->
                <!-- Church Groupings hidden for now (mobile). Remove this comment wrapper to restore.
                <div class="space-y-2">
                    <button 
                        @click="toggleDropdown('mobileGroups')"
                        class="mobile-nav-link w-full text-left !flex justify-between items-center"
                    >
                        <span>{{ $t('navigation.groups') }}</span>
                        <svg 
                            class="w-4 h-4 transition-transform duration-200"
                            :class="{ 'rotate-180': activeDropdown === 'mobileGroups' }"
                            fill="none" 
                            stroke="currentColor" 
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div 
                        v-show="activeDropdown === 'mobileGroups'"
                        class="pl-4 space-y-2"
                    >
                        <Link 
                            :href="route('group')"
                            class="mobile-nav-link"
                        >
                        {{ $t('navigation.groups-mobile') }}
                        </Link>
                        <Link 
                            v-for="link in groupLinks"
                            :key="link.route"
                            :href="route(link.route)"
                            class="mobile-nav-link"
                        >
                            {{ $t(link.text) }}
                        </Link>
                    </div>
                </div>
                -->

                <NavLink 
                    :href="route('event')"
                    :active="route().current('event')"
                    class="mobile-nav-link"
                >
                {{ $t('navigation.events') }}
                </NavLink>

                <NavLink 
                    :href="route('gallery')"
                    :active="route().current('gallery')"
                    class="mobile-nav-link"
                >
                {{ $t('navigation.gallery') }}
                </NavLink>
                <div class="ml-2 flex items-center">
                    <Link :href="accountLink.href" class="btn-primary">
                        <component :is="accountLink.icon" class="h-4 w-4" />
                        {{ accountLink.label }}
                    </Link>
                </div>
               <DropdownFlowbite />
            </div>
        </div>
    </nav>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { LayoutDashboard, LogIn, Users } from 'lucide-vue-next';
import NavLink from '@/Components/NavLink.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import DropdownFlowbite from './DropdownFlowbite.vue';


defineProps({
    canLogin: {
        type: Boolean,
    },
});

// Signed in: officers go to the admin dashboard, members to the members area.
const page = usePage();
const accountLink = computed(() => {
    const auth = page.props.auth;
    if (!auth?.user) return { label: 'Member login', href: route('login'), icon: LogIn };
    return auth.can?.['access admin']
        ? { label: 'Dashboard', href: route('dashboard'), icon: LayoutDashboard }
        : { label: 'Members area', href: route('members.home'), icon: Users };
});

// State
const isScrolled = ref(false);
const isMobileMenuOpen = ref(false);
const activeDropdown = ref(null);
const showAboutSubnav = ref(false);
const showGroupSubnav = ref(false);

let aboutSubnavTimeout, groupSubnavTimeout;

// Methods
const openAboutSubnav = () => {
    clearTimeout(aboutSubnavTimeout);
    aboutSubnavTimeout = setTimeout(() => {
        showAboutSubnav.value = true;
    }, 300);
};

const closeAboutSubnav = () => {
    clearTimeout(aboutSubnavTimeout);
    aboutSubnavTimeout = setTimeout(() => {
        showAboutSubnav.value = false;
    }, 300); 
};

const openGroupSubnav = () => {
    clearTimeout(groupSubnavTimeout);
    groupSubnavTimeout = setTimeout(() => {
        showGroupSubnav.value = true;
    }, 300); 
};

const closeGroupSubnav = () => {
    clearTimeout(groupSubnavTimeout); 
    groupSubnavTimeout = setTimeout(() => {
        showGroupSubnav.value = false;
    }, 300); 
};

const toggleDropdown = (name) => {
    activeDropdown.value = activeDropdown.value === name ? null : name;
};

// Used by the Church Groupings menu, which is commented out in the template for now.
const groupLinks = [
    { route: 'group.elementary', text: 'navigation.groups.elementary' },
    { route: 'group.highschool.1styear', text: 'navigation.groups.highschool' },
    { route: 'group.2ndyear.3rdyear', text: 'navigation.groups.2nd-3rd' },
    { route: 'group.4thyear', text: 'navigation.groups.4th' },
    { route: 'group.youth', text: 'navigation.groups.youth' },
    { route: 'group.parents', text: 'navigation.groups.parents' }
];

onMounted(() => {
    window.addEventListener('scroll', () => {
        isScrolled.value = window.scrollY > 20;
    });
});
</script>

<style scoped>
.nav-link {
    @apply text-base font-semibold text-slate-700 hover:text-indigo-600 transition-colors duration-200
}

.mobile-nav-link {
    @apply block px-3 py-2 rounded-md text-lg font-semibold text-gray-700 hover:text-indigo-600 
    hover:bg-gray-50 transition-colors duration-200
   
}

.btn-primary {
    @apply inline-flex items-center gap-2 whitespace-nowrap rounded-lg bg-indigo-600 px-4 py-2 text-base font-semibold text-white
    shadow-md shadow-indigo-600/20 transition-colors duration-200 hover:bg-indigo-700
    focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2
}
</style>
