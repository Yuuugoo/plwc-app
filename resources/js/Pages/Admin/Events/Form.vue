<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ImagePlus, Loader2, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { toLocalInput } from '@/lib/dates';
import { compressImage } from '@/lib/compressImage';

const props = defineProps({ event: { type: Object, default: null } });
const editing = computed(() => !!props.event);

const form = useForm({
    title: props.event?.title ?? '',
    description: props.event?.description ?? '',
    location: props.event?.location ?? '',
    starts_at: toLocalInput(props.event?.starts_at),
    ends_at: toLocalInput(props.event?.ends_at),
    is_public: props.event?.is_public ?? false,
    image: null,
    remove_image: false,
});

// ---- Cover photo ----
const fileInput = ref(null);
const preparing = ref(false);
const photoProblem = ref('');
const previewUrl = ref(null);
const shownImage = computed(() => previewUrl.value ?? (form.remove_image ? null : props.event?.image));
const setPreview = (file) => {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
    previewUrl.value = file ? URL.createObjectURL(file) : null;
};
onBeforeUnmount(() => setPreview(null));

const pickPhoto = async (event) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    photoProblem.value = '';
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        photoProblem.value = 'Please choose a JPG, PNG or WebP photo.';
        return;
    }
    preparing.value = true;
    const ready = await compressImage(file);
    preparing.value = false;
    if (ready.size > 8 * 1024 * 1024) {
        photoProblem.value = 'That photo is too large (over 8 MB).';
        return;
    }
    form.image = ready;
    form.remove_image = false;
    setPreview(ready);
};
const removePhoto = () => {
    form.image = null;
    form.remove_image = !!props.event?.image;
    setPreview(null);
};

const submit = () => {
    const options = { forceFormData: true, preserveScroll: true };
    form.transform((data) => ({
        ...data,
        is_public: data.is_public ? 1 : 0,
        remove_image: data.remove_image ? 1 : 0,
        ...(editing.value ? { _method: 'put' } : {}),
    }));
    editing.value
        ? form.post(route('admin.events.update', props.event.id), options)
        : form.post(route('admin.events.store'), options);
};
</script>

<template>
    <AuthenticatedLayout
        :title="editing ? 'Edit event' : 'New event'"
        :breadcrumbs="[{ label: 'Events', href: route('admin.events.index') }, { label: editing ? event.title : 'New' }]"
    >
        <form class="mx-auto max-w-3xl" @submit.prevent="submit">
            <Card>
                <CardContent class="space-y-5 pt-5 sm:pt-6">
                    <FormField label="Title" for="title" :error="form.errors.title">
                        <Input id="title" v-model="form.title" required maxlength="150" placeholder="e.g. Youth Retreat" />
                    </FormField>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField label="Starts" for="starts_at" :error="form.errors.starts_at">
                            <Input id="starts_at" v-model="form.starts_at" type="datetime-local" required />
                        </FormField>
                        <FormField label="Ends" for="ends_at" :error="form.errors.ends_at" optional>
                            <Input id="ends_at" v-model="form.ends_at" type="datetime-local" :min="form.starts_at || undefined" />
                        </FormField>
                    </div>
                    <FormField label="Location" for="location" :error="form.errors.location" optional>
                        <Input id="location" v-model="form.location" maxlength="150" placeholder="e.g. Church hall" />
                    </FormField>
                    <FormField label="Description" for="description" :error="form.errors.description" optional>
                        <Textarea id="description" v-model="form.description" rows="5" maxlength="3000" />
                    </FormField>
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-foreground">Cover photo <span class="font-normal text-muted-foreground">(optional, shown on the public Events page)</span></p>
                        <div v-if="shownImage" class="relative overflow-hidden rounded-xl border border-border">
                            <img :src="shownImage" alt="Event cover" class="aspect-[16/9] w-full object-cover" />
                            <div class="absolute right-2 top-2 flex gap-2">
                                <Button type="button" size="sm" variant="secondary" @click="fileInput.click()"><ImagePlus /> Replace</Button>
                                <Button type="button" size="sm" variant="secondary" class="text-destructive" @click="removePhoto"><Trash2 /> Remove</Button>
                            </div>
                        </div>
                        <button
                            v-else
                            type="button"
                            class="flex aspect-[16/9] w-full flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-border text-sm text-muted-foreground transition hover:border-primary/50 hover:bg-accent/40"
                            @click="fileInput.click()"
                        >
                            <Loader2 v-if="preparing" class="h-6 w-6 animate-spin" />
                            <ImagePlus v-else class="h-6 w-6" />
                            {{ preparing ? 'Preparing photo…' : 'Choose a photo' }}
                        </button>
                        <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="pickPhoto" />
                        <p v-if="photoProblem || form.errors.image" class="text-sm font-medium text-destructive">{{ photoProblem || form.errors.image }}</p>
                    </div>
                    <label class="flex items-start gap-3 rounded-lg border border-border p-3">
                        <input v-model="form.is_public" type="checkbox" class="mt-0.5 rounded border-input text-primary focus:ring-ring" />
                        <span>
                            <span class="block text-sm font-medium text-foreground">Also show on the public website</span>
                            <span class="block text-xs text-muted-foreground">Public events appear on the home page and the Events page. Leave off for members-only events.</span>
                        </span>
                    </label>
                </CardContent>
            </Card>

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button as-child variant="outline"><Link :href="route('admin.events.index')">Cancel</Link></Button>
                <Button type="submit" :disabled="form.processing || preparing">
                    <Loader2 v-if="form.processing" class="animate-spin" /> {{ editing ? 'Save changes' : 'Add event' }}
                </Button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
