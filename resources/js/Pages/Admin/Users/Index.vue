<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Check, EllipsisVertical, ImageOff, Loader2, Search, ShieldCheck, Trash2, UserPlus, UserRoundX, Users } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { Avatar } from '@/Components/ui/avatar';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { confirm } from '@/Components/ui/alert-dialog';
import { cn } from '@/lib/utils';

const props = defineProps({
    users: Object,
    filters: Object,
    counts: Object,
    roles: Array,
});

const page = usePage();
const me = computed(() => page.props.auth.user);
const canManageUsers = computed(() => !!page.props.auth.can?.['manage users']);
// Only a super-admin may act on another super-admin (the server enforces this too).
const isProtected = (user) => !canManageUsers.value && user.roles.includes('super-admin');
// The ⋯ menu holds Change roles / Delete (super-admin only), Revoke access (approved accounts)
// and Remove profile picture (when there is one).
const hasMenu = (user) => canManageUsers.value || user.status === 'approved' || !!user.avatar_url;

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
const statusVariant = { pending: 'warning', approved: 'success', rejected: 'destructive' };

// Search (debounced)
const search = ref(props.filters.search ?? '');
let timer;
watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => router.get(route('admin.users.index'), { status: props.filters.status, search: value || undefined }, { preserveState: true, replace: true }), 300);
});

const busy = ref(null);
const send = (method, url, user, data = {}) => {
    busy.value = user.id;
    router[method](url, data, { preserveScroll: true, onFinish: () => (busy.value = null) });
};
const approve = (user) => send('post', route('admin.users.approve', user.id), user);
const reject = async (user) => {
    const revoking = user.status === 'approved';
    const ok = await confirm({
        title: revoking ? `Revoke ${user.name}'s access?` : `Reject ${user.name}'s request?`,
        description: revoking
            ? 'They will be signed out and will not be able to sign in again until approved.'
            : 'They will not be able to sign in. You can still approve them later.',
        confirmText: revoking ? 'Revoke access' : 'Reject request',
        destructive: true,
    });
    if (ok) send('post', route('admin.users.reject', user.id), user);
};
const removeAvatar = async (user) => {
    const ok = await confirm({
        title: `Remove ${user.name}'s profile picture?`,
        description: 'Use this if the photo is not suitable. They can upload a new one from their profile.',
        confirmText: 'Remove picture',
        destructive: true,
    });
    if (ok) send('delete', route('admin.users.avatar.destroy', user.id), user);
};
const destroy = async (user) => {
    const ok = await confirm({
        title: `Delete ${user.name}'s account?`,
        description: 'This permanently deletes the account. This cannot be undone.',
        confirmText: 'Delete account',
        destructive: true,
    });
    if (ok) send('delete', route('admin.users.destroy', user.id), user);
};

// Roles dialog
const rolesUser = ref(null);
const roleSelection = ref([]);
const savingRoles = ref(false);
const openRoles = (user) => {
    rolesUser.value = user;
    roleSelection.value = [...user.roles];
};
const saveRoles = () => {
    savingRoles.value = true;
    router.put(route('admin.users.roles', rolesUser.value.id), { roles: roleSelection.value }, {
        preserveScroll: true,
        onSuccess: () => (rolesUser.value = null),
        onFinish: () => (savingRoles.value = false),
    });
};

// Create account dialog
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
</script>

<template>
    <AuthenticatedLayout title="Users" description="Approve account requests and manage who can do what.">
        <template v-if="canManageUsers" #actions>
            <Button @click="showCreate = true"><UserPlus /> Create account</Button>
        </template>

        <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <nav class="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1" aria-label="Filter by status">
                <Link
                    v-for="tab in tabs"
                    :key="tab.key"
                    :href="route('admin.users.index', { status: tab.key, search: filters.search || undefined })"
                    preserve-state
                    :aria-current="filters.status === tab.key ? 'page' : undefined"
                    :class="cn(
                        'inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition',
                        filters.status === tab.key ? 'bg-primary text-primary-foreground' : 'border border-border bg-white text-foreground hover:bg-accent',
                    )"
                >
                    {{ tab.label }}
                    <span :class="cn('rounded-full px-2 text-xs', filters.status === tab.key ? 'bg-white/20' : 'bg-muted')">{{ tabCount(tab.key) }}</span>
                </Link>
            </nav>
            <div class="relative lg:w-72">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input v-model="search" type="search" placeholder="Search name or email…" class="pl-9" aria-label="Search users" />
            </div>
        </div>

        <Card v-if="users.data.length" class="divide-y divide-border overflow-hidden">
            <div v-for="user in users.data" :key="user.id" class="flex flex-col gap-4 p-4 sm:flex-row sm:items-start sm:p-5">
                <div class="flex min-w-0 flex-1 gap-3">
                    <Avatar :src="user.avatar_url" :name="user.name" />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-foreground">{{ user.name }}</span>
                            <Badge v-if="user.id === me.id" variant="secondary">You</Badge>
                            <Badge :variant="statusVariant[user.status]" class="capitalize">{{ user.status }}</Badge>
                        </div>
                        <p class="break-all text-sm text-muted-foreground">{{ user.email }}</p>
                        <p v-if="user.request_note" class="mt-2 rounded-lg bg-muted px-3 py-2 text-sm italic text-foreground/80">&ldquo;{{ user.request_note }}&rdquo;</p>
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <Badge v-for="role in user.roles" :key="role" variant="info">{{ roleLabel(role) }}</Badge>
                            <span v-if="!user.roles.length" class="text-xs text-muted-foreground">No role</span>
                        </div>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Requested {{ user.created_at }}
                            <template v-if="user.approved_at"> · Approved {{ user.approved_at }}<template v-if="user.approved_by"> by {{ user.approved_by }}</template></template>
                        </p>
                    </div>
                </div>

                <p v-if="user.id !== me.id && isProtected(user)" class="shrink-0 pl-[52px] text-xs text-muted-foreground sm:pl-0">Only a Super Admin can change this account</p>
                <div v-else-if="user.id !== me.id" class="flex shrink-0 items-center gap-2 pl-[52px] sm:pl-0">
                    <Button v-if="user.status !== 'approved'" size="sm" :disabled="busy === user.id" class="bg-emerald-600 hover:bg-emerald-700" @click="approve(user)">
                        <Loader2 v-if="busy === user.id" class="animate-spin" /><Check v-else /> Approve
                    </Button>
                    <Button v-if="user.status === 'pending'" size="sm" variant="outline" :disabled="busy === user.id" @click="reject(user)">Reject</Button>
                    <DropdownMenu v-if="hasMenu(user)">
                        <DropdownMenuTrigger as-child>
                            <Button variant="ghost" size="icon" class="h-8 w-8" :aria-label="`More actions for ${user.name}`"><EllipsisVertical /></Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent>
                            <DropdownMenuItem v-if="canManageUsers" @select="openRoles(user)"><ShieldCheck /> Change roles</DropdownMenuItem>
                            <DropdownMenuItem v-if="user.avatar_url" @select="removeAvatar(user)"><ImageOff /> Remove profile picture</DropdownMenuItem>
                            <DropdownMenuItem v-if="user.status === 'approved'" destructive @select="reject(user)"><UserRoundX /> Revoke access</DropdownMenuItem>
                            <template v-if="canManageUsers">
                                <DropdownMenuSeparator class="my-1" />
                                <DropdownMenuItem destructive @select="destroy(user)"><Trash2 /> Delete account</DropdownMenuItem>
                            </template>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </Card>

        <Card v-else class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent text-primary"><Users class="h-6 w-6" /></span>
            <p class="mt-4 font-semibold text-foreground">{{ filters.status === 'pending' ? 'No pending requests' : 'No users found' }}</p>
            <p class="mt-1 text-sm text-muted-foreground">{{ filters.status === 'pending' ? 'New account requests will appear here.' : 'Try a different filter or search.' }}</p>
        </Card>

        <Pagination :paginator="users" class="mt-6" />

        <!-- Change roles -->
        <Dialog :open="!!rolesUser" @update:open="(open) => !open && (rolesUser = null)">
            <DialogContent v-if="rolesUser">
                <div class="space-y-1.5">
                    <DialogTitle>Roles for {{ rolesUser.name }}</DialogTitle>
                    <DialogDescription>Roles decide which parts of the admin site this person can use.</DialogDescription>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="role in roles"
                        :key="role.name"
                        :class="cn('flex cursor-pointer items-center gap-3 rounded-lg border px-3 py-2.5 text-sm transition', roleSelection.includes(role.name) ? 'border-primary bg-accent' : 'border-border hover:bg-muted')"
                    >
                        <input v-model="roleSelection" type="checkbox" :value="role.name" class="rounded border-input text-primary focus:ring-ring" />
                        <span class="font-medium">{{ role.label }}</span>
                    </label>
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button variant="outline" @click="rolesUser = null">Cancel</Button>
                    <Button :disabled="savingRoles" @click="saveRoles"><Loader2 v-if="savingRoles" class="animate-spin" /> Save roles</Button>
                </div>
            </DialogContent>
        </Dialog>

        <!-- Create account -->
        <Dialog v-model:open="showCreate">
            <DialogContent>
                <div class="space-y-1.5">
                    <DialogTitle>Create an account</DialogTitle>
                    <DialogDescription>The account is approved immediately. Share the temporary password privately and ask them to change it from their profile.</DialogDescription>
                </div>
                <form class="space-y-4" @submit.prevent="createUser">
                    <FormField label="Name" for="new-name" :error="createForm.errors.name">
                        <Input id="new-name" v-model="createForm.name" required />
                    </FormField>
                    <FormField label="Email" for="new-email" :error="createForm.errors.email">
                        <Input id="new-email" v-model="createForm.email" type="email" required />
                    </FormField>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField label="Temporary password" for="new-password" :error="createForm.errors.password">
                            <Input id="new-password" v-model="createForm.password" type="text" required autocomplete="off" />
                        </FormField>
                        <FormField label="Role" for="new-role" :error="createForm.errors.role">
                            <NativeSelect id="new-role" v-model="createForm.role">
                                <option v-for="role in roles" :key="role.name" :value="role.name">{{ role.label }}</option>
                            </NativeSelect>
                        </FormField>
                    </div>
                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" @click="showCreate = false">Cancel</Button>
                        <Button type="submit" :disabled="createForm.processing"><Loader2 v-if="createForm.processing" class="animate-spin" /> Create account</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </AuthenticatedLayout>
</template>
