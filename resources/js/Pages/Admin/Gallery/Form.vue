<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ImageOff, Loader2, RotateCcw, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import ImageDropzone from '@/Components/Admin/ImageDropzone.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';

const props = defineProps({
    album: { type: Object, default: null },
    types: { type: Array, default: () => [] },
    limits: { type: Object, required: true },
});

const editing = computed(() => !!props.album);

const form = useForm({
    name: props.album?.name ?? '',
    type: props.album?.type ?? '',
    description: props.album?.description ?? '',
    images: [],
    remove_images: [],
});

const failed = ref(new Set());
const preparingPhotos = ref(false);
const existing = computed(() => props.album?.images ?? []);
const keptCount = computed(() => existing.value.length - form.remove_images.length);

const toggleRemove = (path) => {
    form.remove_images = form.remove_images.includes(path)
        ? form.remove_images.filter((p) => p !== path)
        : [...form.remove_images, path];
};

// Laravel reports per-file errors as images.0, images.1, …
const imageErrors = computed(() => Object.entries(form.errors)
    .filter(([key]) => key === 'images' || key.startsWith('images.'))
    .map(([, message]) => message));

const submit = () => {
    if (editing.value) {
        // Files can't be sent with PUT in PHP, so spoof the method on a POST.
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(route('admin.gallery.update', props.album.id), { forceFormData: true, preserveScroll: true });
    } else {
        form.post(route('admin.gallery.store'), { forceFormData: true, preserveScroll: true });
    }
};
</script>

<template>
    <AuthenticatedLayout
        :title="editing ? 'Edit album' : 'New album'"
        :breadcrumbs="[{ label: 'Gallery', href: route('admin.gallery.index') }, { label: editing ? album.name : 'New album' }]"
    >
        <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
            <Card class="lg:col-span-1 lg:self-start">
                <CardHeader>
                    <CardTitle>Details</CardTitle>
                    <CardDescription>Shown with the album on the Gallery page.</CardDescription>
                </CardHeader>
                <CardContent class="space-y-5">
                    <FormField label="Album name" for="name" :error="form.errors.name">
                        <Input id="name" v-model="form.name" maxlength="50" required placeholder="e.g. Youth Retreat 2026" />
                    </FormField>

                    <FormField label="Type" for="type" :error="form.errors.type" hint="Pick one or type your own.">
                        <Input id="type" v-model="form.type" list="album-types" maxlength="50" required placeholder="e.g. Retreat" />
                        <datalist id="album-types">
                            <option v-for="type in types" :key="type" :value="type" />
                        </datalist>
                    </FormField>

                    <FormField label="Description" for="description" :error="form.errors.description" optional>
                        <Textarea id="description" v-model="form.description" rows="4" maxlength="2000" placeholder="A short note about the event" />
                    </FormField>
                </CardContent>
            </Card>

            <div class="space-y-6 lg:col-span-2">
                <Card v-if="editing">
                    <CardHeader>
                        <CardTitle>Current photos</CardTitle>
                        <CardDescription>
                            {{ keptCount }} of {{ existing.length }} will be kept.
                            Tap the bin to remove a photo when you save.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <ul v-if="existing.length" class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-5">
                            <li v-for="image in existing" :key="image.path" class="relative aspect-square overflow-hidden rounded-lg bg-muted ring-1 ring-border">
                                <img
                                    v-if="!failed.has(image.path)"
                                    :src="image.url"
                                    alt=""
                                    loading="lazy"
                                    :class="['h-full w-full object-cover transition', form.remove_images.includes(image.path) && 'opacity-30 grayscale']"
                                    @error="failed.add(image.path)"
                                />
                                <div v-else class="flex h-full w-full items-center justify-center text-muted-foreground"><ImageOff class="h-5 w-5" /></div>
                                <span v-if="form.remove_images.includes(image.path)" class="absolute inset-x-0 top-1/2 -translate-y-1/2 text-center text-xs font-semibold text-destructive">Will be removed</span>
                                <button
                                    type="button"
                                    :class="['absolute right-1 top-1 rounded-full p-1.5 text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-white', form.remove_images.includes(image.path) ? 'bg-slate-700 hover:bg-slate-800' : 'bg-black/60 hover:bg-destructive']"
                                    :aria-label="form.remove_images.includes(image.path) ? 'Keep this photo' : 'Remove this photo'"
                                    @click="toggleRemove(image.path)"
                                >
                                    <RotateCcw v-if="form.remove_images.includes(image.path)" class="h-3.5 w-3.5" />
                                    <Trash2 v-else class="h-3.5 w-3.5" />
                                </button>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-muted-foreground">This album has no photos yet.</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{{ editing ? 'Add photos' : 'Photos' }}</CardTitle>
                        <CardDescription>Only share photos everyone in them is happy to have on the public website.</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <ImageDropzone v-model="form.images" v-model:busy="preparingPhotos" :max-files="limits.maxImagesPerSave" :max-mb="limits.maxImageMb" />
                        <ul v-if="imageErrors.length" class="space-y-1 text-sm font-medium text-destructive">
                            <li v-for="(message, i) in imageErrors" :key="i">{{ message }}</li>
                        </ul>
                        <div v-if="form.progress" class="h-2 overflow-hidden rounded-full bg-muted" role="progressbar" :aria-valuenow="form.progress.percentage" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full bg-primary transition-all" :style="{ width: `${form.progress.percentage}%` }" />
                        </div>
                    </CardContent>
                </Card>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button as-child variant="outline">
                        <Link :href="route('admin.gallery.index')">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing || preparingPhotos">
                        <Loader2 v-if="form.processing" class="animate-spin" />
                        {{ form.processing ? (form.progress ? `Uploading… ${form.progress.percentage}%` : 'Saving…') : editing ? 'Save changes' : 'Create album' }}
                    </Button>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
