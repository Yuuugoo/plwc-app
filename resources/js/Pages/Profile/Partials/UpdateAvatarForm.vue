<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Camera, Loader2, Trash2 } from 'lucide-vue-next';
import { Avatar } from '@/Components/ui/avatar';
import { Button } from '@/Components/ui/button';
import { confirm } from '@/Components/ui/alert-dialog';

const user = computed(() => usePage().props.auth.user);
const input = ref(null);
const localPreview = ref(null);
const removing = ref(false);

const form = useForm({ avatar: null });

const shown = computed(() => localPreview.value || user.value.avatar_url);

const clearPreview = () => {
    if (localPreview.value) URL.revokeObjectURL(localPreview.value);
    localPreview.value = null;
};
onBeforeUnmount(clearPreview);

// Upload straight after choosing a photo: one step for non-technical users.
const choose = (event) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;

    clearPreview();
    localPreview.value = URL.createObjectURL(file);
    form.clearErrors();
    form.avatar = file;
    form.post(route('profile.avatar.update'), {
        preserveScroll: true,
        forceFormData: true,
        onFinish: () => { form.reset('avatar'); clearPreview(); },
    });
};

const remove = async () => {
    const ok = await confirm({
        title: 'Remove your profile picture?',
        description: 'Your initials will be shown instead.',
        confirmText: 'Remove picture',
        destructive: true,
    });
    if (!ok) return;
    removing.value = true;
    router.delete(route('profile.avatar.destroy'), { preserveScroll: true, onFinish: () => (removing.value = false) });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">Profile picture</h2>
            <p class="mt-1 text-sm text-gray-600">
                Helps other members and officers recognise you. Only signed-in members can see it; it is never shown on the public website.
            </p>
        </header>

        <div class="mt-6 flex flex-col gap-5 sm:flex-row sm:items-center">
            <div class="relative w-fit">
                <Avatar :src="shown" :name="user.name" class="h-24 w-24 text-2xl [&_span]:text-2xl" />
                <span v-if="form.processing" class="absolute inset-0 flex items-center justify-center rounded-full bg-black/40">
                    <Loader2 class="h-6 w-6 animate-spin text-white" />
                </span>
            </div>

            <div class="space-y-2">
                <div class="flex flex-wrap gap-2">
                    <Button type="button" :disabled="form.processing || removing" @click="input?.click()">
                        <Camera /> {{ user.avatar_url ? 'Change picture' : 'Upload a picture' }}
                    </Button>
                    <Button v-if="user.avatar_url" type="button" variant="outline" :disabled="form.processing || removing" @click="remove">
                        <Loader2 v-if="removing" class="animate-spin" /><Trash2 v-else /> Remove
                    </Button>
                </div>
                <p class="text-xs text-muted-foreground">JPG, PNG or WebP, up to 4 MB. A clear photo of your face works best.</p>
                <p v-if="form.errors.avatar" class="text-sm text-destructive">{{ form.errors.avatar }}</p>
                <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" aria-label="Choose a profile picture" @change="choose" />
            </div>
        </div>
    </section>
</template>
