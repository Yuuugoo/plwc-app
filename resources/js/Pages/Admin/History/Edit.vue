<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown, ArrowLeft, ArrowRight, ArrowUp, ExternalLink, FolderPlus, ImageUp, Loader2, Pencil, Plus, Trash2, X,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import ImageDropzone from '@/Components/Admin/ImageDropzone.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { confirm } from '@/Components/ui/alert-dialog';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { cn } from '@/lib/utils';

const props = defineProps({
    intro: Object,
    milestones: Array,
    groups: Array,
    maxPhotos: Number,
    maxImageMb: Number,
});

const keep = { preserveScroll: true, preserveState: true };

const tabs = [
    { id: 'timeline', label: 'Timeline' },
    { id: 'photos', label: 'Photos' },
    { id: 'text', label: 'Page text' },
];
const tab = ref(new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '').get('tab') || 'timeline');
const setTab = (id) => {
    tab.value = id;
    window.history.replaceState(window.history.state, '', `?tab=${id}`);
};

// ---------------- Page text ----------------
const introForm = useForm({
    title: props.intro.title ?? '',
    description: props.intro.description ?? '',
    story: props.intro.story ?? '',
});
const saveIntro = () => introForm.put(route('admin.history.intro'), { ...keep, onSuccess: () => introForm.defaults() });

// ---------------- Timeline ----------------
let nextKey = 0;
const withKey = (m) => ({
    _key: nextKey++,
    period: m.period ?? '',
    title: m.title ?? '',
    description: m.description ?? '',
    details: (m.details ?? []).map((d) => ({ _key: nextKey++, year: d.year ?? '', text: d.text ?? '' })),
});
const timeline = useForm({ milestones: props.milestones.map(withKey) });
const addMilestone = () => timeline.milestones.push(withKey({ details: [] }));
const removeMilestone = async (index) => {
    const m = timeline.milestones[index];
    if ((m.title || m.description) && !(await confirm({ title: `Remove "${m.title || 'this period'}"?`, description: 'It disappears from the page when you save the timeline.', confirmText: 'Remove', destructive: true }))) return;
    timeline.milestones.splice(index, 1);
};
const moveMilestone = (index, delta) => {
    const target = index + delta;
    if (target < 0 || target >= timeline.milestones.length) return;
    const [m] = timeline.milestones.splice(index, 1);
    timeline.milestones.splice(target, 0, m);
};
const addDetail = (m) => m.details.push({ _key: nextKey++, year: '', text: '' });
const tlError = (path) => timeline.errors[`milestones.${path}`];
const saveTimeline = () => {
    timeline
        .transform((data) => ({
            milestones: data.milestones.map(({ _key, details, ...m }) => ({ ...m, details: details.map(({ _key: k, ...d }) => d) })),
        }))
        .put(route('admin.history.timeline'), { ...keep, onSuccess: () => timeline.defaults() });
};

// ---------------- Photos ----------------
const newGroup = useForm({ title: '' });
const addGroup = () => newGroup.post(route('admin.history.groups.store'), { ...keep, onSuccess: () => newGroup.reset() });

const renaming = ref(null); // group id
const renameTitle = ref('');
const startRename = (group) => { renaming.value = group.id; renameTitle.value = group.title; };
const saveRename = (group) => router.put(route('admin.history.groups.update', group.id), { title: renameTitle.value }, { ...keep, onSuccess: () => (renaming.value = null) });

const moveGroup = (group, direction) => router.post(route('admin.history.groups.move', group.id), { direction }, keep);
const deleteGroup = async (group) => {
    if (await confirm({
        title: `Delete "${group.title}"?`,
        description: group.photos.length ? `Its ${group.photos.length} photo(s) will be deleted too.` : 'This section has no photos.',
        confirmText: 'Delete', destructive: true,
    })) router.delete(route('admin.history.groups.destroy', group.id), keep);
};

// One upload box per section.
const uploads = ref({}); // group id -> File[]
const preparing = ref({}); // group id -> bool
const uploading = ref(null);
const uploadErrors = ref({});
const upload = (group) => {
    uploading.value = group.id;
    router.post(route('admin.history.photos.store', group.id), { images: uploads.value[group.id] }, {
        ...keep,
        forceFormData: true,
        onSuccess: () => { uploads.value[group.id] = []; uploadErrors.value[group.id] = null; },
        onError: (e) => (uploadErrors.value[group.id] = Object.values(e)[0]),
        onFinish: () => (uploading.value = null),
    });
};

const movePhoto = (photo, direction) => router.post(route('admin.history.photos.move', photo.id), { direction }, keep);
const deletePhoto = async (photo) => {
    if (await confirm({ title: 'Delete this photo?', description: photo.caption || undefined, confirmText: 'Delete', destructive: true })) {
        router.delete(route('admin.history.photos.destroy', photo.id), keep);
    }
};

const editing = ref(null); // { photo, group }
const photoForm = useForm({ caption: '', group_id: null });
const editPhoto = (photo, group) => {
    editing.value = { photo, group };
    photoForm.caption = photo.caption ?? '';
    photoForm.group_id = group.id;
    photoForm.clearErrors();
};
const savePhoto = () => photoForm.put(route('admin.history.photos.update', editing.value.photo.id), { ...keep, onSuccess: () => (editing.value = null) });

const photoCount = computed(() => props.groups.reduce((n, g) => n + g.photos.length, 0));
</script>

<template>
    <AuthenticatedLayout title="Church history" description="The public &quot;Our History&quot; page: timeline, photo gallery and intro text.">
        <template #actions>
            <Button as="a" :href="route('about.history')" target="_blank" variant="outline"><ExternalLink /> View page</Button>
        </template>

        <nav class="mb-6 flex gap-1 overflow-x-auto" aria-label="Sections">
            <button
                v-for="t in tabs"
                :key="t.id"
                type="button"
                :aria-current="tab === t.id ? 'page' : undefined"
                :class="cn('inline-flex shrink-0 items-center gap-1.5 rounded-full px-4 py-2 text-sm font-semibold transition', tab === t.id ? 'bg-primary text-primary-foreground' : 'border border-border bg-white text-foreground hover:bg-accent')"
                @click="setTab(t.id)"
            >
                {{ t.label }}
                <span v-if="t.id === 'timeline'" class="text-xs opacity-75">{{ milestones.length }}</span>
                <span v-if="t.id === 'photos'" class="text-xs opacity-75">{{ photoCount }}</span>
            </button>
        </nav>

        <!-- ============ Timeline ============ -->
        <form v-if="tab === 'timeline'" class="mx-auto max-w-4xl space-y-4" @submit.prevent="saveTimeline">
            <p class="text-sm text-muted-foreground">Each period is a card on the page. Visitors tap a card to see its key events. Changes go live when you save.</p>

            <Card v-for="(m, index) in timeline.milestones" :key="m._key">
                <CardContent class="space-y-4 p-4 sm:p-5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-accent-foreground">{{ index + 1 }}</span>
                        <span class="truncate font-semibold text-foreground">{{ m.title || 'New period' }}</span>
                        <div class="ml-auto flex shrink-0">
                            <Button type="button" variant="ghost" size="icon" class="h-8 w-8" :disabled="index === 0" :aria-label="`Move period ${index + 1} up`" @click="moveMilestone(index, -1)"><ArrowUp /></Button>
                            <Button type="button" variant="ghost" size="icon" class="h-8 w-8" :disabled="index === timeline.milestones.length - 1" :aria-label="`Move period ${index + 1} down`" @click="moveMilestone(index, 1)"><ArrowDown /></Button>
                            <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-destructive hover:bg-red-50 hover:text-destructive" :aria-label="`Remove period ${index + 1}`" @click="removeMilestone(index)"><Trash2 /></Button>
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-[10rem_1fr]">
                        <FormField label="Year or period" :for="`period-${m._key}`" :error="tlError(`${index}.period`)">
                            <Input :id="`period-${m._key}`" v-model="m.period" maxlength="50" placeholder="e.g. 2010 or 2020–2022" required />
                        </FormField>
                        <FormField label="Title" :for="`title-${m._key}`" :error="tlError(`${index}.title`)">
                            <Input :id="`title-${m._key}`" v-model="m.title" maxlength="150" placeholder="e.g. The church is founded" required />
                        </FormField>
                    </div>
                    <FormField label="Description" :for="`desc-${m._key}`" :error="tlError(`${index}.description`)" optional>
                        <Textarea :id="`desc-${m._key}`" v-model="m.description" rows="3" maxlength="3000" />
                    </FormField>

                    <div class="space-y-2">
                        <p class="text-sm font-medium text-foreground">Key events <span class="font-normal text-muted-foreground">(optional)</span></p>
                        <div v-for="(d, di) in m.details" :key="d._key" class="flex items-start gap-2">
                            <Input v-model="d.year" class="w-24 shrink-0" maxlength="20" placeholder="Year" :aria-label="`Year of key event ${di + 1}`" />
                            <div class="min-w-0 flex-1">
                                <Input v-model="d.text" maxlength="300" placeholder="What happened" required :aria-label="`Key event ${di + 1}`" />
                                <p v-if="tlError(`${index}.details.${di}.text`)" class="mt-1 text-xs font-medium text-destructive">{{ tlError(`${index}.details.${di}.text`) }}</p>
                            </div>
                            <Button type="button" variant="ghost" size="icon" class="shrink-0 text-muted-foreground hover:text-destructive" :aria-label="`Remove key event ${di + 1}`" @click="m.details.splice(di, 1)"><X /></Button>
                        </div>
                        <Button type="button" variant="ghost" size="sm" class="text-primary" @click="addDetail(m)"><Plus /> Add key event</Button>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="!timeline.milestones.length" class="px-6 py-10 text-center text-sm text-muted-foreground">
                The timeline is empty. The page shows "Our timeline is being written" until you add a period.
            </Card>

            <div class="flex flex-col gap-2 sm:flex-row sm:justify-between">
                <Button type="button" variant="outline" @click="addMilestone"><Plus /> Add period</Button>
                <Button type="submit" :disabled="timeline.processing || !timeline.isDirty">
                    <Loader2 v-if="timeline.processing" class="animate-spin" /> {{ timeline.isDirty ? 'Save timeline' : 'Saved' }}
                </Button>
            </div>
        </form>

        <!-- ============ Photos ============ -->
        <div v-else-if="tab === 'photos'" class="space-y-6">
            <p class="text-sm text-muted-foreground">Photos are grouped into sections such as an era or a year. Uploads and changes go live straight away.</p>

            <Card v-for="(group, gi) in groups" :key="group.id">
                <CardHeader class="flex flex-row items-center gap-2 space-y-0">
                    <form v-if="renaming === group.id" class="flex min-w-0 flex-1 gap-2" @submit.prevent="saveRename(group)">
                        <Input v-model="renameTitle" maxlength="100" required class="h-9" aria-label="Section name" />
                        <Button type="submit" size="sm">Save</Button>
                        <Button type="button" size="sm" variant="ghost" @click="renaming = null">Cancel</Button>
                    </form>
                    <template v-else>
                        <CardTitle class="min-w-0 flex-1 truncate">{{ group.title }}</CardTitle>
                        <span class="shrink-0 text-sm text-muted-foreground">{{ group.photos.length }} photos</span>
                    </template>
                    <div class="flex shrink-0">
                        <Button variant="ghost" size="icon" class="h-8 w-8" :aria-label="`Rename ${group.title}`" @click="startRename(group)"><Pencil /></Button>
                        <Button variant="ghost" size="icon" class="h-8 w-8" :disabled="gi === 0" :aria-label="`Move ${group.title} up`" @click="moveGroup(group, 'up')"><ArrowUp /></Button>
                        <Button variant="ghost" size="icon" class="h-8 w-8" :disabled="gi === groups.length - 1" :aria-label="`Move ${group.title} down`" @click="moveGroup(group, 'down')"><ArrowDown /></Button>
                        <Button variant="ghost" size="icon" class="h-8 w-8 text-destructive hover:bg-red-50 hover:text-destructive" :aria-label="`Delete ${group.title}`" @click="deleteGroup(group)"><Trash2 /></Button>
                    </div>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div v-if="group.photos.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        <figure v-for="(photo, pi) in group.photos" :key="photo.id" class="group overflow-hidden rounded-xl border border-border bg-white">
                            <div class="relative aspect-[4/3] bg-muted">
                                <img :src="photo.thumb" :alt="photo.caption || group.title" loading="lazy" class="h-full w-full object-cover" />
                                <div class="absolute inset-x-0 bottom-0 flex justify-between gap-1 bg-gradient-to-t from-slate-900/70 to-transparent p-1.5 pt-6">
                                    <div class="flex">
                                        <button type="button" class="rounded-md p-1.5 text-white hover:bg-white/20 disabled:opacity-30" :disabled="pi === 0" aria-label="Move photo earlier" @click="movePhoto(photo, 'up')"><ArrowLeft class="h-4 w-4" /></button>
                                        <button type="button" class="rounded-md p-1.5 text-white hover:bg-white/20 disabled:opacity-30" :disabled="pi === group.photos.length - 1" aria-label="Move photo later" @click="movePhoto(photo, 'down')"><ArrowRight class="h-4 w-4" /></button>
                                    </div>
                                    <div class="flex">
                                        <button type="button" class="rounded-md p-1.5 text-white hover:bg-white/20" aria-label="Edit caption" @click="editPhoto(photo, group)"><Pencil class="h-4 w-4" /></button>
                                        <button type="button" class="rounded-md p-1.5 text-white hover:bg-red-500/80" aria-label="Delete photo" @click="deletePhoto(photo)"><Trash2 class="h-4 w-4" /></button>
                                    </div>
                                </div>
                            </div>
                            <figcaption class="truncate px-2.5 py-2 text-xs" :class="photo.caption ? 'text-foreground' : 'italic text-muted-foreground'">
                                {{ photo.caption || 'No caption' }}
                            </figcaption>
                        </figure>
                    </div>

                    <ImageDropzone
                        v-model="uploads[group.id]"
                        v-model:busy="preparing[group.id]"
                        :max-files="maxPhotos"
                        :max-mb="maxImageMb"
                        :hint="`Add photos to ${group.title}`"
                    />
                    <p v-if="uploadErrors[group.id]" class="text-sm font-medium text-destructive">{{ uploadErrors[group.id] }}</p>
                    <div v-if="uploads[group.id]?.length" class="flex justify-end">
                        <Button :disabled="uploading === group.id || preparing[group.id]" @click="upload(group)">
                            <Loader2 v-if="uploading === group.id" class="animate-spin" /><ImageUp v-else />
                            Upload {{ uploads[group.id].length }} {{ uploads[group.id].length === 1 ? 'photo' : 'photos' }}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{{ groups.length ? 'Add another section' : 'Add your first section' }}</CardTitle>
                    <CardDescription>For example "The early years", "2010" or "Pandemic". Sections without photos aren't shown on the page.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form class="flex flex-col gap-2 sm:flex-row" @submit.prevent="addGroup">
                        <Input v-model="newGroup.title" maxlength="100" required placeholder="Section name" aria-label="New section name" />
                        <Button type="submit" class="shrink-0" :disabled="newGroup.processing"><FolderPlus /> Add section</Button>
                    </form>
                    <p v-if="newGroup.errors.title" class="mt-2 text-sm font-medium text-destructive">{{ newGroup.errors.title }}</p>
                </CardContent>
            </Card>
        </div>

        <!-- ============ Page text ============ -->
        <form v-else class="mx-auto max-w-3xl space-y-6" @submit.prevent="saveIntro">
            <Card>
                <CardContent class="space-y-5 pt-5 sm:pt-6">
                    <FormField label="Page heading" for="h-title" :error="introForm.errors.title">
                        <Input id="h-title" v-model="introForm.title" maxlength="120" required />
                    </FormField>
                    <FormField label="Subheading" for="h-desc" :error="introForm.errors.description" optional>
                        <Textarea id="h-desc" v-model="introForm.description" rows="2" maxlength="400" />
                    </FormField>
                    <FormField label="Our story" for="h-story" :error="introForm.errors.story" hint="Shown above the timeline. Leave empty to show only the timeline. Line breaks are kept." optional>
                        <Textarea id="h-story" v-model="introForm.story" rows="10" maxlength="10000" />
                    </FormField>
                </CardContent>
            </Card>
            <div class="flex justify-end">
                <Button type="submit" :disabled="introForm.processing || !introForm.isDirty">
                    <Loader2 v-if="introForm.processing" class="animate-spin" /> {{ introForm.isDirty ? 'Save page text' : 'Saved' }}
                </Button>
            </div>
        </form>

        <!-- Edit photo -->
        <Dialog :open="!!editing" @update:open="(v) => !v && (editing = null)">
            <DialogContent>
                <div>
                    <DialogTitle>Edit photo</DialogTitle>
                    <DialogDescription class="mt-1">The caption appears on the photo and in the full-size view.</DialogDescription>
                </div>
                <img v-if="editing" :src="editing.photo.thumb" alt="" class="max-h-56 w-full rounded-lg object-cover" />
                <form class="space-y-5" @submit.prevent="savePhoto">
                    <FormField label="Caption" for="p-caption" :error="photoForm.errors.caption" optional>
                        <Input id="p-caption" v-model="photoForm.caption" maxlength="200" placeholder="e.g. First church building, 2010" />
                    </FormField>
                    <FormField label="Section" for="p-group" :error="photoForm.errors.group_id">
                        <NativeSelect id="p-group" v-model="photoForm.group_id">
                            <option v-for="g in groups" :key="g.id" :value="g.id">{{ g.title }}</option>
                        </NativeSelect>
                    </FormField>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" @click="editing = null">Cancel</Button>
                        <Button type="submit" :disabled="photoForm.processing"><Loader2 v-if="photoForm.processing" class="animate-spin" /> Save</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </AuthenticatedLayout>
</template>
