<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    users: Object,
    filters: Object,
    counts: Object,
    roles: Array,
});

const page = usePage();
const can = computed(() => page.props.auth.can ?? {});
const me = computed(() => page.props.auth.user);
const canManageUsers = computed(() => !!can.value['manage users']);

const tabs = [
    { key: 'pending', label: 'Requests' },
    { key: 'approved', label: 'Approved' },
    { key: 'rejected', label: 'Rejected' },
    { key: 'all', label: 'All' },
];
const tabCount = (key) => key === 'all'
    ? Object.values(props.counts ?? {}).reduce((a, b) => a + Number(b), 0)
    : Number(props.counts?.[key] ?? 0);

const roleLabel = (name) => props.roles.find((r) => r.name === name)?.label ?? name;

// Search (debounced)
const search = ref(props.filters.search ?? '');
let searchTimer;
watch(search, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(route('admin.users.index'), { status: props.filters.status, search: value || undefined }, { preserveState: true, replace: true });
    }, 300);
});

const busy = ref(null);
const act = (method, url, user, data = {}) => {
    busy.value = user.id;
    router[method](url, data, { preserveScroll: true, onFinish: () => (busy.value = null) });
};
const approve = (user) => act('post', route('admin.users.approve', user.id), user);
const reject = (user) => {
    if (confirm(`Reject the account request from ${user.name}? They will not be able to sign in.`)) {
        act('post', route('admin.users.reject', user.id), user);
    }
};
const destroy = (user) => {
    if (confirm(`Permanently delete ${user.name}'s account? This cannot be undone.`)) {
        act('delete', route('admin.users.destroy', user.id), user);
    }
};

// Role editing
const editingRoles = ref(null);
const roleSelection = ref([]);
const startEditRoles = (user) => {
    editingRoles.value = user.id;
    roleSelection.value = [...user.roles];
};
const saveRoles = (user) => {
    router.put(route('admin.users.roles', user.id), { roles: roleSelection.value }, {
        preserveScroll: true,
        onSuccess: () => (editingRoles.value = null),
    });
};

// Create account
const showCreate = ref(false);
const createForm = useForm({ name: '', email: '', password: '', role: 'member' });
const createUser = () => {
    createForm.post(route('admin.users.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            showCreate.value = false;
        },
    });
};

const statusStyle = {
    pending: 'bg-amber-100 text-amber-800',
    approved: 'bg-emerald-100 text-emerald-800',
    rejected: 'bg-red-100 text-red-700',
};
const inputClass = 'mt-1 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
</script>

<template>
    <Head title="Users" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-6xl space-y-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Users</h1>
                    <p class="mt-1 text-sm text-slate-600">Approve account requests and manage who can do what.</p>
                </div>
                <button
                    v-if="canManageUsers"
                    type="button"
                    @click="showCreate = !showCreate"
                    class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                >
                    {{ showCreate ? 'Cancel' : 'Create account' }}
                </button>
            </div>

            <!-- Create account -->
            <form v-if="showCreate" @submit.prevent="createUser" class="grid gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
                <label class="block text-sm font-medium text-slate-700">Name
                    <input v-model="createForm.name" type="text" required :class="inputClass" />
                    <InputError class="mt-1" :message="createForm.errors.name" />
                </label>
                <label class="block text-sm font-medium text-slate-700">Email
                    <input v-model="createForm.email" type="email" required :class="inputClass" />
                    <InputError class="mt-1" :message="createForm.errors.email" />
                </label>
                <label class="block text-sm font-medium text-slate-700">Temporary password
                    <input v-model="createForm.password" type="text" required autocomplete="off" :class="inputClass" />
                    <InputError class="mt-1" :message="createForm.errors.password" />
                </label>
                <label class="block text-sm font-medium text-slate-700">Role
                    <select v-model="createForm.role" :class="inputClass">
                        <option v-for="role in roles" :key="role.name" :value="role.name">{{ role.label }}</option>
                    </select>
                    <InputError class="mt-1" :message="createForm.errors.role" />
                </label>
                <button type="submit" :disabled="createForm.processing" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60">
                    Create
                </button>
            </form>

            <!-- Tabs + search -->
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <nav class="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1" aria-label="Filter by status">
                    <Link
                        v-for="tab in tabs"
                        :key="tab.key"
                        :href="route('admin.users.index', { status: tab.key, search: filters.search || undefined })"
                        preserve-state
                        class="inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="filters.status === tab.key ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50'"
                    >
                        {{ tab.label }}
                        <span class="rounded-full px-2 text-xs" :class="filters.status === tab.key ? 'bg-white/20' : 'bg-slate-100'">{{ tabCount(tab.key) }}</span>
                    </Link>
                </nav>
                <input v-model="search" type="search" placeholder="Search name or email…" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 lg:w-72" />
            </div>

            <!-- List -->
            <div v-if="users.data.length" class="divide-y divide-slate-100 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                <div v-for="user in users.data" :key="user.id" class="flex flex-col gap-4 p-5 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-900">{{ user.name }}</span>
                            <span v-if="user.id === me.id" class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">You</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold capitalize" :class="statusStyle[user.status]">{{ user.status }}</span>
                        </div>
                        <p class="mt-0.5 break-all text-sm text-slate-600">{{ user.email }}</p>
                        <p v-if="user.request_note" class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-sm italic text-slate-700">&ldquo;{{ user.request_note }}&rdquo;</p>
                        <p class="mt-2 text-xs text-slate-500">
                            Requested {{ user.created_at }}
                            <template v-if="user.approved_at"> · Approved {{ user.approved_at }}<template v-if="user.approved_by"> by {{ user.approved_by }}</template></template>
                        </p>

                        <!-- Roles -->
                        <div v-if="editingRoles !== user.id" class="mt-3 flex flex-wrap items-center gap-1.5">
                            <span v-for="role in user.roles" :key="role" class="rounded-lg bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700">{{ roleLabel(role) }}</span>
                            <span v-if="!user.roles.length" class="text-xs text-slate-400">No role</span>
                            <button v-if="canManageUsers && user.id !== me.id" type="button" @click="startEditRoles(user)" class="ml-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700">Edit roles</button>
                        </div>
                        <div v-else class="mt-3 rounded-xl border border-slate-200 p-3">
                            <div class="flex flex-wrap gap-x-4 gap-y-2">
                                <label v-for="role in roles" :key="role.name" class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" :value="role.name" v-model="roleSelection" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                    {{ role.label }}
                                </label>
                            </div>
                            <div class="mt-3 flex gap-2">
                                <button type="button" @click="saveRoles(user)" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Save roles</button>
                                <button type="button" @click="editingRoles = null" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                            </div>
                        </div>
                    </div>

                    <div v-if="user.id !== me.id" class="flex shrink-0 flex-wrap gap-2">
                        <button
                            v-if="user.status !== 'approved'"
                            type="button"
                            :disabled="busy === user.id"
                            @click="approve(user)"
                            class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                        >Approve</button>
                        <button
                            v-if="user.status !== 'rejected'"
                            type="button"
                            :disabled="busy === user.id"
                            @click="reject(user)"
                            class="rounded-xl px-4 py-2 text-sm font-semibold text-red-700 ring-1 ring-red-200 transition hover:bg-red-50 disabled:opacity-60"
                        >{{ user.status === 'approved' ? 'Revoke access' : 'Reject' }}</button>
                        <button
                            v-if="canManageUsers"
                            type="button"
                            :disabled="busy === user.id"
                            @click="destroy(user)"
                            class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-50 disabled:opacity-60"
                        >Delete</button>
                    </div>
                </div>
            </div>

            <div v-else class="rounded-2xl bg-white px-6 py-16 text-center shadow-sm ring-1 ring-slate-200">
                <p class="font-semibold text-slate-900">{{ filters.status === 'pending' ? 'No pending requests' : 'No users found' }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ filters.status === 'pending' ? 'New account requests will appear here.' : 'Try a different filter or search.' }}</p>
            </div>

            <!-- Pagination -->
            <nav v-if="users.last_page > 1" class="flex flex-wrap justify-center gap-1" aria-label="Pagination">
                <template v-for="link in users.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        class="rounded-lg px-3 py-1.5 text-sm"
                        :class="link.active ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50'"
                        v-html="link.label"
                    />
                    <span v-else class="rounded-lg px-3 py-1.5 text-sm text-slate-400" v-html="link.label" />
                </template>
            </nav>
        </div>
    </AuthenticatedLayout>
</template>
