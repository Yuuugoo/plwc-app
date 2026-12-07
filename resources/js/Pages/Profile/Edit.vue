<script setup>
import MembersLayout from '@/Layouts/MembersLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateAvatarForm from './Partials/UpdateAvatarForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <MembersLayout title="My profile" narrow>
        <h1 class="text-3xl font-bold tracking-tight text-foreground">My profile</h1>
        <p class="mt-2 text-muted-foreground">Update your picture, name, email and password.</p>
        <div class="mt-8 space-y-6">
            <div class="rounded-xl border border-border bg-white p-5 shadow-sm sm:p-8">
                <UpdateAvatarForm class="max-w-xl" />
            </div>

            <div class="rounded-xl border border-border bg-white p-5 shadow-sm sm:p-8">
                <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" class="max-w-xl" />
            </div>

            <div class="rounded-xl border border-border bg-white p-5 shadow-sm sm:p-8">
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <div class="rounded-xl border border-red-200 bg-white p-5 shadow-sm sm:p-8">
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </MembersLayout>
</template>
