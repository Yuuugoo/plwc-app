<script setup>
import { Link } from '@inertiajs/vue3';

const year = new Date().getFullYear();

const links = [
    { route: 'home', text: 'navigation.home' },
    { route: 'about', text: 'navigation.about' },
    { route: 'event', text: 'navigation.events' },
    { route: 'gallery', text: 'navigation.gallery' },
];
</script>

<template>
    <footer class="bg-slate-900 text-slate-300">
        <div class="mx-auto grid max-w-7xl gap-12 px-6 py-16 sm:grid-cols-2 lg:grid-cols-12 lg:px-8">
            <!-- Brand -->
            <div class="lg:col-span-4">
                <Link href="/" class="inline-flex rounded-2xl bg-white p-3 shadow-lg">
                    <img src="/images/plwc-logo.png" class="h-14 w-auto" alt="PLWC | Philippine Lake-Wood Church" />
                </Link>
                <p class="mt-5 max-w-xs leading-relaxed text-slate-400">{{ $t('footer.tagline') }}</p>
            </div>

            <!-- Explore -->
            <div class="lg:col-span-2">
                <h2 class="text-sm font-semibold uppercase tracking-widest text-white">{{ $t('footer.explore') }}</h2>
                <ul class="mt-5 space-y-3">
                    <li v-for="link in links" :key="link.route">
                        <Link :href="route(link.route)" class="transition hover:text-white">{{ $t(link.text) }}</Link>
                    </li>
                    <li>
                        <Link :href="route('login')" class="transition hover:text-white">Member login</Link>
                    </li>
                </ul>
            </div>

            <!-- Contact -->
            <div class="lg:col-span-2">
                <h2 class="text-sm font-semibold uppercase tracking-widest text-white">{{ $t('footer.contact') }}</h2>
                <ul class="mt-5 space-y-4">
                    <li class="flex items-start gap-3">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-indigo-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M2 3.5A1.5 1.5 0 0 1 3.5 2h1.148a1.5 1.5 0 0 1 1.465 1.175l.716 3.223a1.5 1.5 0 0 1-1.052 1.767l-.933.267c-.41.117-.643.555-.48.95a11.542 11.542 0 0 0 6.254 6.254c.395.163.833-.07.95-.48l.267-.933a1.5 1.5 0 0 1 1.767-1.052l3.223.716A1.5 1.5 0 0 1 18 15.352V16.5a1.5 1.5 0 0 1-1.5 1.5H15c-1.149 0-2.263-.15-3.326-.43A13.022 13.022 0 0 1 2.43 8.326 13.019 13.019 0 0 1 2 5V3.5Z" clip-rule="evenodd" />
                        </svg>
                        <span class="sr-only">Contact Number</span>
                        <span>(+63)-123456789</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-indigo-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M3 4a2 2 0 0 0-2 2v1.161l8.441 4.221a1.25 1.25 0 0 0 1.118 0L19 7.162V6a2 2 0 0 0-2-2H3Z" />
                            <path d="m19 8.839-7.77 3.885a2.75 2.75 0 0 1-2.46 0L1 8.839V14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.839Z" />
                        </svg>
                        <span class="sr-only">Email Address</span>
                        <span class="break-all">plwc-sample-mail@gmail.com</span>
                    </li>
                </ul>
            </div>

            <!-- Location -->
            <div class="sm:col-span-2 lg:col-span-4">
                <h2 class="text-sm font-semibold uppercase tracking-widest text-white">{{ $t('footer.location') }}</h2>
                <div class="mt-5 overflow-hidden rounded-2xl bg-slate-800 ring-1 ring-white/10">
                    <iframe
                        class="block h-56 w-full"
                        style="border:0"
                        loading="lazy"
                        allowfullscreen
                        title="Map to Philippine Lake-Wood Church"
                        referrerpolicy="no-referrer-when-downgrade"
                        src="https://www.google.com/maps/embed/v1/place?key=AIzaSyB7_O5viX6-eTise2y8B8DtAcIGJe6VjhE
                            &q=Hope+Integrated+School">
                    </iframe>
                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="border-t border-white/10">
            <p class="mx-auto max-w-7xl px-6 py-6 text-center text-sm text-slate-500 lg:px-8">
                © {{ year }} <Link href="/" class="hover:text-slate-300">Philippine Lake-Wood Church</Link>. {{ $t('footer.rights') }}
            </p>
        </div>
    </footer>
</template>
