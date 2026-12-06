<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { ImageUp, Loader2, X } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { compressImage } from '@/lib/compressImage';

/**
 * Pick photos by tapping or drag-and-drop, with previews.
 * Large photos are resized in the browser before upload (see compressImage).
 * v-model is an array of File objects (or a single File when multiple=false);
 * v-model:busy is true while photos are being prepared.
 */
const props = defineProps({
    multiple: { type: Boolean, default: true },
    maxFiles: { type: Number, default: 20 },
    maxMb: { type: Number, default: 8 },
    accept: { type: String, default: 'image/jpeg,image/png,image/webp' },
    /** How many photos the album already has (counts toward nothing, just for the hint). */
    hint: { type: String, default: '' },
});
const model = defineModel({ type: [Array, Object, null], default: () => [] });
const busy = defineModel('busy', { type: Boolean, default: false });
const preparing = ref(0);

const input = ref(null);
const dragging = ref(false);
const problems = ref([]);
const previews = ref(new Map()); // File -> object URL

const files = computed(() => (props.multiple ? model.value ?? [] : model.value ? [model.value] : []));
const acceptTypes = computed(() => props.accept.split(','));

const urlFor = (file) => {
    if (!previews.value.has(file)) previews.value.set(file, URL.createObjectURL(file));
    return previews.value.get(file);
};

// Release preview URLs for files that were removed.
watch(files, (current) => {
    for (const [file, url] of previews.value) {
        if (!current.includes(file)) {
            URL.revokeObjectURL(url);
            previews.value.delete(file);
        }
    }
});
onBeforeUnmount(() => previews.value.forEach((url) => URL.revokeObjectURL(url)));

const addFiles = async (list) => {
    problems.value = [];
    const picked = Array.from(list).filter((file) => {
        if (acceptTypes.value.includes(file.type)) return true;
        problems.value.push(`${file.name}: only JPG, PNG or WebP photos are allowed.`);
        return false;
    });

    const room = props.multiple ? Math.max(props.maxFiles - files.value.length, 0) : 1;
    if (props.multiple && picked.length > room) {
        problems.value.push(`You can add up to ${props.maxFiles} photos per save; ${picked.length - room} were skipped.`);
    }

    const accepted = [];
    busy.value = true;
    preparing.value = Math.min(picked.length, room);
    try {
        // One at a time keeps memory low on phones.
        for (const original of picked.slice(0, room)) {
            const file = await compressImage(original);
            preparing.value--;
            if (file.size > props.maxMb * 1024 * 1024) {
                problems.value.push(`${original.name}: still larger than ${props.maxMb} MB after resizing.`);
            } else {
                accepted.push(file);
            }
        }
    } finally {
        preparing.value = 0;
        busy.value = false;
    }

    if (!props.multiple) {
        if (accepted[0]) model.value = accepted[0];
        return;
    }
    model.value = [...files.value, ...accepted];
};

const onChange = (e) => {
    addFiles(e.target.files);
    e.target.value = '';
};
const onDrop = (e) => {
    dragging.value = false;
    addFiles(e.dataTransfer.files);
};
const remove = (file) => {
    model.value = props.multiple ? files.value.filter((f) => f !== file) : null;
};
const formatSize = (bytes) => (bytes > 1024 * 1024 ? `${(bytes / 1024 / 1024).toFixed(1)} MB` : `${Math.round(bytes / 1024)} KB`);
</script>

<template>
    <div class="space-y-3">
        <button
            type="button"
            :class="cn(
                'flex w-full flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed px-4 py-8 text-center transition focus:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                dragging ? 'border-primary bg-accent' : 'border-input bg-slate-50 hover:border-primary/50 hover:bg-accent/60',
            )"
            @click="input.click()"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-primary shadow-sm ring-1 ring-border">
                <ImageUp class="h-5 w-5" />
            </span>
            <span class="text-sm font-semibold text-foreground">
                {{ multiple ? 'Drop photos here or tap to choose' : 'Drop a photo here or tap to choose' }}
            </span>
            <span class="text-xs text-muted-foreground">
                JPG, PNG or WebP · large photos are resized automatically<template v-if="multiple"> · {{ maxFiles }} per save</template>
                <template v-if="hint"> · {{ hint }}</template>
            </span>
        </button>
        <input ref="input" type="file" class="sr-only" :accept="accept" :multiple="multiple" tabindex="-1" @change="onChange" />

        <p v-if="preparing" class="flex items-center gap-2 text-sm text-muted-foreground" role="status">
            <Loader2 class="h-4 w-4 animate-spin" /> Preparing {{ preparing }} {{ preparing === 1 ? 'photo' : 'photos' }}…
        </p>

        <ul v-if="problems.length" class="space-y-1 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
            <li v-for="(problem, i) in problems" :key="i">{{ problem }}</li>
        </ul>

        <ul v-if="multiple && files.length" class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-5">
            <li v-for="file in files" :key="file.name + file.size + file.lastModified" class="group relative aspect-square overflow-hidden rounded-lg bg-muted ring-1 ring-border">
                <img :src="urlFor(file)" :alt="file.name" class="h-full w-full object-cover" />
                <span class="absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/70 to-transparent px-2 pb-1 pt-4 text-[10px] text-white">{{ formatSize(file.size) }}</span>
                <button
                    type="button"
                    class="absolute right-1 top-1 rounded-full bg-black/60 p-1 text-white transition hover:bg-black/80 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    :aria-label="`Remove ${file.name}`"
                    @click="remove(file)"
                >
                    <X class="h-3.5 w-3.5" />
                </button>
            </li>
        </ul>
    </div>
</template>
