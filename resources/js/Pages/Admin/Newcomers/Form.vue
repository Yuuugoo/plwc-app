<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Loader2, Trash2, Upload } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import { Avatar } from '@/Components/ui/avatar';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { compressImage } from '@/lib/compressImage';

const props = defineProps({
    newcomer: { type: Object, default: null },
    gradeLevels: { type: Array, required: true },
    maxAvatarMb: { type: Number, default: 4 },
});

const editing = computed(() => !!props.newcomer);

const form = useForm({
    name: props.newcomer?.name ?? '',
    grade_level: props.newcomer?.grade_level ?? '',
    introduction_content: props.newcomer?.introduction_content ?? '',
    avatar: null,
    remove_avatar: false,
});

// Photo preview
const fileInput = ref(null);
const previewUrl = ref(null);
const photoProblem = ref('');
watch(() => form.avatar, (file, _old) => {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
    previewUrl.value = file ? URL.createObjectURL(file) : null;
});
onBeforeUnmount(() => previewUrl.value && URL.revokeObjectURL(previewUrl.value));

const shownAvatar = computed(() => previewUrl.value ?? (form.remove_avatar ? null : props.newcomer?.avatar_url));

const pickPhoto = async (e) => {
    const picked = e.target.files[0];
    e.target.value = '';
    photoProblem.value = '';
    if (!picked) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(picked.type)) {
        photoProblem.value = 'Please choose a JPG, PNG or WebP photo.';
        return;
    }
    // Profile photos never need to be bigger than 800px.
    const file = await compressImage(picked, { maxDimension: 800, skipBelowBytes: 200 * 1024 });
    if (file.size > props.maxAvatarMb * 1024 * 1024) {
        photoProblem.value = `That photo is larger than ${props.maxAvatarMb} MB.`;
        return;
    }
    form.avatar = file;
    form.remove_avatar = false;
};
const removePhoto = () => {
    form.avatar = null;
    form.remove_avatar = !!props.newcomer?.avatar_url;
};

const submit = () => {
    const options = { forceFormData: true, preserveScroll: true };
    if (editing.value) {
        form.transform((data) => ({ ...data, _method: 'put', remove_avatar: data.remove_avatar ? 1 : 0 }))
            .post(route('admin.newcomers.update', props.newcomer.id), options);
    } else {
        form.transform(({ remove_avatar, ...data }) => data).post(route('admin.newcomers.store'), options);
    }
};
</script>

<template>
    <AuthenticatedLayout
        :title="editing ? 'Edit newcomer' : 'Add newcomer'"
        :breadcrumbs="[{ label: 'Newcomers', href: route('admin.newcomers.index') }, { label: editing ? newcomer.name : 'Add newcomer' }]"
    >
        <form class="mx-auto max-w-3xl" @submit.prevent="submit">
            <Card>
                <CardHeader>
                    <CardTitle>Introduction</CardTitle>
                    <CardDescription>Only signed-in members can see this. Ask permission before adding a photo, especially for minors.</CardDescription>
                </CardHeader>
                <CardContent class="space-y-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <Avatar :src="shownAvatar" :name="form.name" class="h-20 w-20 text-xl" />
                        <div class="space-y-2">
                            <div class="flex flex-wrap gap-2">
                                <Button type="button" variant="outline" size="sm" @click="fileInput.click()"><Upload /> {{ shownAvatar ? 'Change photo' : 'Upload photo' }}</Button>
                                <Button v-if="shownAvatar" type="button" variant="ghost" size="sm" class="text-destructive hover:bg-red-50 hover:text-destructive" @click="removePhoto"><Trash2 /> Remove</Button>
                            </div>
                            <p class="text-xs text-muted-foreground">Optional · JPG, PNG or WebP · up to {{ maxAvatarMb }} MB</p>
                            <p v-if="photoProblem || form.errors.avatar" class="text-sm font-medium text-destructive">{{ photoProblem || form.errors.avatar }}</p>
                        </div>
                        <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1" @change="pickPhoto" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField label="Name" for="name" :error="form.errors.name">
                            <Input id="name" v-model="form.name" required maxlength="255" autocomplete="off" />
                        </FormField>
                        <FormField label="Grade level" for="grade_level" :error="form.errors.grade_level">
                            <NativeSelect id="grade_level" v-model="form.grade_level" required>
                                <option value="" disabled>Select grade level</option>
                                <option v-for="level in gradeLevels" :key="level" :value="level">{{ level }}</option>
                            </NativeSelect>
                        </FormField>
                    </div>

                    <FormField label="Introduction" for="introduction_content" :error="form.errors.introduction_content" :hint="`${form.introduction_content.length}/2000`">
                        <Textarea id="introduction_content" v-model="form.introduction_content" rows="5" required maxlength="2000" placeholder="A few friendly words so members can welcome them" />
                    </FormField>
                </CardContent>
            </Card>

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button as-child variant="outline">
                    <Link :href="route('admin.newcomers.index')">Cancel</Link>
                </Button>
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="animate-spin" />
                    {{ form.processing ? 'Saving…' : editing ? 'Save changes' : 'Add newcomer' }}
                </Button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
