<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Check, Download, ImagePlus, Loader2, Pencil, Trash2 } from 'lucide-vue-next';
import { toPng } from 'html-to-image';
import '@fontsource/quicksand/500.css';
import '@fontsource/quicksand/600.css';
import '@fontsource/quicksand/700.css';
import '@fontsource/playfair-display/900-italic.css';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PosterBlock from '@/Components/Worship/PosterBlock.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { Label } from '@/Components/ui/label';
import { NativeSelect } from '@/Components/ui/native-select';
import { confirm } from '@/Components/ui/alert-dialog';
import { toast } from '@/Components/ui/sonner';
import { letter, resolveItem, splitFlow } from '@/Support/worship';
import { formatDay } from '@/lib/dates';
import { cn } from '@/lib/utils';

const props = defineProps({
    service: { type: Object, required: true },
    backgrounds: { type: Array, default: () => [] },
});

// ---- Options (remembered on this device) ----
const SIZES = {
    a4: { label: 'Portrait (A4)', width: 1080, height: 1528 },
    feed: { label: 'Facebook / Instagram (4:5)', width: 1080, height: 1350 },
};
const saved = JSON.parse(localStorage.getItem('plwc.poster') || '{}');
const options = reactive({
    background: saved.background ?? 'plain',
    fade: saved.fade ?? 65,
    light: saved.light ?? false,
    size: SIZES[saved.size] ? saved.size : 'a4',
    flowScale: 1,
    ministryScale: 1,
});
watch(options, () => localStorage.setItem('plwc.poster', JSON.stringify({
    background: options.background, fade: options.fade, light: options.light, size: options.size,
})), { deep: true });

// Same-origin path, so the image can be copied into the PNG.
const sameOrigin = (url) => { try { const u = new URL(url, location.href); return u.pathname + u.search; } catch { return url; } };
const backgroundUrl = computed(() => {
    const bg = props.backgrounds.find((b) => String(b.id) === String(options.background));
    return bg ? sameOrigin(bg.url) : null;
});
// A deleted background falls back to plain.
watch(() => props.backgrounds, () => { if (options.background !== 'plain' && !backgroundUrl.value) options.background = 'plain'; }, { immediate: true });

const size = computed(() => SIZES[options.size]);
const theme = computed(() => (options.light
    ? { text: '#ffffff', letter: '#c7d7ff', song: '#ffd66b', scripture: '#ffb3f2', accent: '#e3efe8', muted: '#e5e7eb', paper: '#1f2937', overlay: '17, 24, 39' }
    : { text: '#2b3a42', letter: '#3b6fc4', song: '#c9961a', scripture: '#a62aa6', accent: '#87a596', muted: '#6b7f75', paper: '#f4f2ee', overlay: '244, 242, 238' }));

// ---- Content as blocks, so long lists can continue on a second image ----
const flowBlocks = computed(() => {
    const { before, main } = splitFlow(props.service.items.map((i) => resolveItem(i, props.service.ministries)));
    return [
        ...before.map((item) => ({ kind: 'before', item })),
        ...(before.length && main.length ? [{ kind: 'gap' }] : []),
        ...main.map((item, i) => ({ kind: 'main', item, letter: letter(i) })),
    ];
});
const ministryBlocks = computed(() => [
    ...props.service.ministries.map((row) => ({ kind: 'ministry', row })),
    ...props.service.ministry_blocks.map((block) => ({ kind: 'block', block })),
]);

const posters = computed(() => [
    { key: 'ministry', title: 'Ministry Announcement', file: 'ministry-announcement', blocks: ministryBlocks.value, scale: options.ministryScale, scaleKey: 'ministryScale' },
    { key: 'flow', title: '✣ Worship Flow ✣', file: 'worship-flow', blocks: flowBlocks.value, scale: options.flowScale, scaleKey: 'flowScale' },
].filter((p) => p.blocks.length));

const longDate = computed(() => formatDay(props.service.service_date, { month: 'long', day: 'numeric', year: 'numeric' }));

// Poster layout in poster pixels.
const PAD_X = 84;
const PAD_TOP = 56;
const PAD_BOTTOM = 64;
const HEADER = 150; // logo row
const TITLE = 118; // title line (first image only)
const DATE = 64; // date line

// Measured heights → pages ([[block indexes]] per poster).
const measureRefs = ref({});
const pages = ref({});
const paginate = async () => {
    await nextTick();
    await document.fonts?.ready;
    const result = {};
    for (const poster of posters.value) {
        const nodes = measureRefs.value[poster.key]?.children ?? [];
        const heights = Array.from(nodes, (n) => n.getBoundingClientRect().height);
        const room = (first) => size.value.height - PAD_TOP - PAD_BOTTOM - HEADER - DATE - (first ? TITLE : 0);
        const list = [[]];
        let used = 0;
        heights.forEach((h, i) => {
            const page = list.at(-1);
            if (page.length && used + h > room(list.length === 1)) {
                // Don't start a page with a gap.
                if (poster.blocks[i].kind === 'gap') return;
                list.push([]);
                used = 0;
            }
            list.at(-1).push(i);
            used += h;
        });
        result[poster.key] = list;
    }
    pages.value = result;
};
// Shrink the text (down to 75%) so each poster fits on one image when it can.
// Runs on open and when the size changes; the sliders can still change it after.
let fitting = false;
const autoFit = async () => {
    fitting = true;
    for (const poster of posters.value) options[poster.scaleKey] = 1;
    await paginate();
    for (const poster of posters.value) {
        for (let scale = 0.97; (pages.value[poster.key]?.length ?? 1) > 1 && scale >= 0.75; scale -= 0.03) {
            options[poster.scaleKey] = Math.round(scale * 100) / 100;
            await paginate();
        }
    }
    fitting = false;
};
onMounted(autoFit);
watch(() => options.size, autoFit);
watch(() => [options.flowScale, options.ministryScale, posters.value.length], () => { if (!fitting) paginate(); });

// ---- Preview scale ----
const previewWidth = 360;
const previewScale = computed(() => previewWidth / size.value.width);

// ---- Export ----
const pageRefs = ref({});
const busy = ref(null);
const fileName = (poster, index, total) => `${poster.file}-${props.service.service_date}${total > 1 ? `-${index + 1}` : ''}.png`;

const exportPage = async (poster, index) => {
    const node = pageRefs.value[`${poster.key}-${index}`];
    const dataUrl = await toPng(node, { width: size.value.width, height: size.value.height, pixelRatio: 1, cacheBust: true });
    const a = document.createElement('a');
    a.href = dataUrl;
    a.download = fileName(poster, index, pages.value[poster.key].length);
    a.click();
};
const download = async (poster, index) => {
    busy.value = `${poster.key}-${index}`;
    try {
        await exportPage(poster, index);
    } catch (e) {
        console.error(e);
        toast.error('The image could not be created. Try again, or pick another background.');
    } finally {
        busy.value = null;
    }
};
const downloadAll = async () => {
    busy.value = 'all';
    try {
        for (const poster of posters.value) {
            for (let i = 0; i < (pages.value[poster.key]?.length ?? 0); i++) await exportPage(poster, i);
        }
    } catch (e) {
        console.error(e);
        toast.error('The images could not be created. Try again, or pick another background.');
    } finally {
        busy.value = null;
    }
};

// ---- Background library ----
const upload = useForm({ name: '', image: null });
const fileInput = ref(null);
const pick = (event) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    upload.image = file;
    upload.post(route('admin.worship.backgrounds.store'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => { options.background = props.backgrounds[0]?.id ?? 'plain'; },
        onFinish: () => upload.reset(),
    });
};
const removeBackground = async (bg) => {
    const ok = await confirm({ title: `Delete the background “${bg.name}”?`, description: 'Images you already saved are not affected.', confirmText: 'Delete', destructive: true });
    if (ok) router.delete(route('admin.worship.backgrounds.destroy', bg.id), { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout
        title="Save as PNG"
        :description="`Images of the ${longDate} worship flow and ministry announcement, ready to post.`"
        :breadcrumbs="[{ label: 'Worship flow', href: route('admin.worship.index') }, { label: formatDay(service.service_date), href: route('admin.worship.edit', service.id) }, { label: 'Save as PNG' }]"
    >
        <template #actions>
            <Button as-child variant="outline"><Link :href="route('admin.worship.edit', service.id)"><Pencil /> Edit text</Link></Button>
            <Button :disabled="!!busy || !posters.length" @click="downloadAll">
                <Loader2 v-if="busy === 'all'" class="animate-spin" /><Download v-else /> Download all
            </Button>
        </template>

        <div class="grid gap-6 lg:grid-cols-[20rem_1fr]">
            <!-- Options -->
            <Card class="lg:sticky lg:top-24 lg:self-start">
                <CardHeader><CardTitle>Design</CardTitle></CardHeader>
                <CardContent class="space-y-6">
                    <div class="space-y-2">
                        <Label>Background</Label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                :class="cn('relative flex aspect-[3/4] items-end justify-center rounded-lg border-2 pb-1 text-[11px] font-medium text-slate-600 transition', options.background === 'plain' ? 'border-primary' : 'border-border hover:border-primary/50')"
                                :style="{ background: '#f4f2ee' }"
                                :aria-pressed="options.background === 'plain'"
                                @click="options.background = 'plain'"
                            >
                                Plain
                                <Check v-if="options.background === 'plain'" class="absolute right-1 top-1 h-4 w-4 rounded-full bg-primary p-0.5 text-white" />
                            </button>
                            <div v-for="bg in backgrounds" :key="bg.id" class="group relative">
                                <button
                                    type="button"
                                    :class="cn('block aspect-[3/4] w-full overflow-hidden rounded-lg border-2 transition', String(options.background) === String(bg.id) ? 'border-primary' : 'border-border hover:border-primary/50')"
                                    :aria-pressed="String(options.background) === String(bg.id)"
                                    :title="bg.name"
                                    @click="options.background = bg.id"
                                >
                                    <img :src="bg.url" :alt="bg.name" class="h-full w-full object-cover" />
                                </button>
                                <Check v-if="String(options.background) === String(bg.id)" class="pointer-events-none absolute right-1 top-1 h-4 w-4 rounded-full bg-primary p-0.5 text-white" />
                                <button type="button" class="absolute bottom-1 right-1 rounded-md bg-white/90 p-1 text-destructive opacity-0 shadow transition focus:opacity-100 group-hover:opacity-100" :aria-label="`Delete background ${bg.name}`" @click="removeBackground(bg)">
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                            <button
                                type="button"
                                class="flex aspect-[3/4] flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed border-border text-[11px] font-medium text-muted-foreground transition hover:border-primary/50 hover:text-foreground disabled:opacity-60"
                                :disabled="upload.processing"
                                @click="fileInput?.click()"
                            >
                                <Loader2 v-if="upload.processing" class="h-5 w-5 animate-spin" /><ImagePlus v-else class="h-5 w-5" />
                                Upload
                            </button>
                        </div>
                        <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" aria-label="Upload a background design" @change="pick" />
                        <p v-if="upload.errors.image" class="text-sm text-destructive">{{ upload.errors.image }}</p>
                        <p class="text-xs text-muted-foreground">Upload your own design (JPG, PNG or WebP, up to 8 MB). It is saved for next time and everyone who manages the worship flow can use it.</p>
                    </div>

                    <div v-if="options.background !== 'plain'" class="space-y-2">
                        <Label for="fade">Soften background <span class="font-normal text-muted-foreground">{{ options.fade }}%</span></Label>
                        <input id="fade" v-model.number="options.fade" type="range" min="0" max="90" step="5" class="w-full accent-primary" />
                        <p class="text-xs text-muted-foreground">Fades the design so the words are easy to read.</p>
                    </div>

                    <div class="space-y-2">
                        <Label>Text colour</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <Button type="button" :variant="options.light ? 'outline' : 'default'" size="sm" @click="options.light = false">Dark</Button>
                            <Button type="button" :variant="options.light ? 'default' : 'outline'" size="sm" @click="options.light = true">Light</Button>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="size">Image size</Label>
                        <NativeSelect id="size" v-model="options.size">
                            <option v-for="(s, key) in SIZES" :key="key" :value="key">{{ s.label }}</option>
                        </NativeSelect>
                    </div>

                    <div v-for="poster in posters" :key="`scale-${poster.key}`" class="space-y-2">
                        <Label :for="`scale-${poster.key}`">
                            {{ poster.key === 'flow' ? 'Worship flow' : 'Ministry' }} text size
                            <span class="font-normal text-muted-foreground">{{ Math.round(options[poster.scaleKey] * 100) }}%</span>
                        </Label>
                        <input :id="`scale-${poster.key}`" v-model.number="options[poster.scaleKey]" type="range" min="0.7" max="1.3" step="0.01" class="w-full accent-primary" />
                        <p v-if="(pages[poster.key]?.length ?? 1) > 1" class="text-xs text-amber-700">Too long for one image even with smaller text, so it continues on a second image.</p>
                    </div>
                </CardContent>
            </Card>

            <!-- Previews -->
            <div>
                <div v-if="!posters.length" class="rounded-xl border border-dashed border-border bg-white px-6 py-16 text-center text-sm text-muted-foreground">
                    This service has no items or ministry roles yet. <Link :href="route('admin.worship.edit', service.id)" class="font-medium text-primary hover:underline">Add them first.</Link>
                </div>
                <div class="flex flex-wrap gap-6">
                    <template v-for="poster in posters" :key="poster.key">
                        <figure v-for="(page, index) in pages[poster.key] ?? []" :key="`${poster.key}-${index}`" class="space-y-2">
                            <div class="overflow-hidden rounded-lg shadow-md ring-1 ring-border" :style="{ width: `${previewWidth}px`, height: `${size.height * previewScale}px` }">
                                <div :style="{ transform: `scale(${previewScale})`, transformOrigin: 'top left', width: `${size.width}px` }">
                                    <!-- The poster itself (this node becomes the PNG) -->
                                    <div
                                        :ref="(el) => { if (el) pageRefs[`${poster.key}-${index}`] = el; }"
                                        :style="{ position: 'relative', width: `${size.width}px`, height: `${size.height}px`, overflow: 'hidden', background: theme.paper, fontFamily: 'Quicksand, sans-serif', color: theme.text }"
                                    >
                                        <img v-if="backgroundUrl" :src="backgroundUrl" alt="" :style="{ position: 'absolute', inset: 0, width: '100%', height: '100%', objectFit: 'cover' }" />
                                        <div v-if="backgroundUrl" :style="{ position: 'absolute', inset: 0, background: `rgba(${theme.overlay}, ${options.fade / 100})` }" />

                                        <div :style="{ position: 'relative', padding: `${PAD_TOP}px ${PAD_X}px ${PAD_BOTTOM}px` }">
                                            <!-- Logo -->
                                            <div :style="{ height: `${HEADER}px`, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '18px' }">
                                                <img src="/images/plwc-logo.png" alt="" :style="{ height: '96px', width: 'auto' }" />
                                                <div :style="{ fontFamily: '\'Times New Roman\', Georgia, serif', color: theme.text, lineHeight: 1.05 }">
                                                    <div :style="{ fontSize: '24px' }">Philippine</div>
                                                    <div :style="{ fontSize: '46px', fontWeight: 700, letterSpacing: '0.5px' }">LAKE - WOOD CHURCH</div>
                                                    <div :style="{ fontSize: '22px', textAlign: 'right' }">The Reformed Church</div>
                                                </div>
                                            </div>
                                            <!-- Title (first image) and date -->
                                            <div v-if="index === 0" :style="{ height: `${TITLE}px`, display: 'flex', alignItems: 'center', justifyContent: 'center', fontFamily: '\'Playfair Display\', Georgia, serif', fontStyle: 'italic', fontWeight: 900, fontSize: '76px', color: theme.accent, whiteSpace: 'nowrap' }">{{ poster.title }}</div>
                                            <div :style="{ height: `${DATE}px`, display: 'flex', alignItems: 'flex-start', justifyContent: 'center', fontSize: '30px', fontWeight: 700, color: theme.accent }">{{ longDate }}</div>
                                            <!-- Content -->
                                            <div :style="{ paddingTop: '8px' }">
                                                <PosterBlock v-for="i in page" :key="i" :block="poster.blocks[i]" :scale="poster.scale" :theme="theme" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <figcaption class="flex items-center justify-between gap-2">
                                <span class="text-sm font-medium text-foreground">
                                    {{ poster.key === 'flow' ? 'Worship flow' : 'Ministry announcement' }}<template v-if="pages[poster.key].length > 1"> ({{ index + 1 }} of {{ pages[poster.key].length }})</template>
                                </span>
                                <Button size="sm" variant="outline" :disabled="!!busy" @click="download(poster, index)">
                                    <Loader2 v-if="busy === `${poster.key}-${index}`" class="animate-spin" /><Download v-else /> PNG
                                </Button>
                            </figcaption>
                        </figure>
                    </template>
                </div>
            </div>
        </div>

        <!-- Off-screen copies used to measure each line before splitting into images -->
        <div aria-hidden="true" style="position: fixed; left: -20000px; top: 0; visibility: hidden; pointer-events: none">
            <div
                v-for="poster in posters"
                :key="`m-${poster.key}`"
                :ref="(el) => { if (el) measureRefs[poster.key] = el; }"
                :style="{ width: `${size.width - PAD_X * 2}px`, fontFamily: 'Quicksand, sans-serif' }"
            >
                <PosterBlock v-for="(block, i) in poster.blocks" :key="i" :block="block" :scale="poster.scale" :theme="theme" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
