<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Copy, ImageDown, Loader2, Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { letter, resolveItem, songList } from '@/Support/worship';
import { formatDay } from '@/lib/dates';

const props = defineProps({
    service: { type: Object, default: null },
    copiedFrom: { type: String, default: null },
    itemTypes: { type: Object, required: true },
    defaults: { type: Object, default: null },
    nextSunday: { type: String, default: null },
});

const editing = computed(() => !!props.service?.id);
const start = props.service ?? props.defaults ?? {};

// A stable key per row so Vue keeps inputs in place while reordering.
let nextKey = 0;
const keyed = (row) => ({ ...row, _key: nextKey++ });
const blankItem = (section) => ({ section, label: '', type: 'text', value: '', note: '', link: '' });
// Song items hold a list of songs, each with its own link.
const blankSong = () => keyed({ title: '', link: '' });
const withSongs = (item) => {
    if (item.type === 'song' && !item.songs?.length) {
        const songs = songList(item).map((song) => keyed({ title: song.title, link: song.link ?? '' }));
        item.songs = songs.length ? songs : [blankSong()];
    } else if (item.songs) {
        item.songs = item.songs.map((song) => (song._key === undefined ? keyed({ link: '', ...song }) : song));
    }
    return item;
};

const form = useForm({
    service_date: props.service?.service_date ?? props.nextSunday ?? '',
    notes: props.service?.notes ?? '',
    items: (start.items ?? []).map((i) => withSongs(keyed({ ...blankItem('main'), ...i }))),
    ministries: (start.ministries ?? []).map((m) => keyed({ role: '', people: '', ...m })),
    ministry_blocks: (start.ministry_blocks ?? []).map((b) => keyed({ title: '', body: '', note: '', ...b })),
});

const placeholder = {
    song: 'Song titles',
    scripture: '',
    text: 'Who',
};

// Roles typed in the ministry announcement below, for "Name from ministry" items.
const roles = computed(() => form.ministries.map((m) => m.role.trim()).filter(Boolean));

// A "Name from ministry" item shows the person given that role in the ministry
// announcement. Its name box edits that same ministry row, so names stay in one place.
const ministryRow = (item) => form.ministries.find((m) => m.role.trim().toLowerCase() === (item.value ?? '').trim().toLowerCase());
const setPeople = (item, people) => { const row = ministryRow(item); if (row) row.people = people; };
const chooseRole = (item, role) => {
    if (role === '__own__') {
        // Type your own name instead: keep the current name as plain text.
        Object.assign(item, { type: 'text', value: resolveItem(item, form.ministries).value ?? '' });
        return;
    }
    Object.assign(item, { value: role, label: role, note: '', link: '' });
};
const useMinistry = (item) => {
    withSongs(item);
    if (item.type !== 'ministry') return;
    const match = roles.value.find((r) => r.toLowerCase() === item.label.trim().toLowerCase());
    Object.assign(item, { value: match ?? '', label: match ?? item.label, note: '', link: '' });
};
// Links only make sense for songs and performances.
const canLink = (item) => item.type === 'song' || item.type === 'performance';

// Fixed items (Opening Prayer, Apostle's Creed, Performance) have their own layout, no type choice.
const CHOOSABLE = ['song', 'scripture', 'text', 'ministry'];
const choosableTypes = computed(() => Object.fromEntries(Object.entries(props.itemTypes).filter(([k]) => CHOOSABLE.includes(k))));
const isFixed = (item) => ['plain', 'opening', 'performance'].includes(item.type);

// Opening prayer: the emcee prays after the passage, so the name lives in the Emcee row.
const emceeRow = computed(() => form.ministries.find((m) => m.role.trim().toLowerCase() === 'emcee'));
// Performance: the group comes from the "Performances" section of the ministry announcement.
const performancesBlock = computed(() => form.ministry_blocks.find((b) => /performance/i.test(b.title)));
const performanceGroup = (item) => (performancesBlock.value ? performancesBlock.value.body : item.value);
const setPerformanceGroup = (item, v) => { if (performancesBlock.value) performancesBlock.value.body = v; else item.value = v; };

// What gets saved for the fixed items, from the ministry announcement.
const finishItem = (item) => {
    if (item.type === 'opening') {
        const emcee = emceeRow.value?.people?.trim();
        return { ...item, note: emcee ? `followed by ${emcee}'s own prayer` : null, link: null };
    }
    if (item.type === 'performance') return { ...item, value: performanceGroup(item) || null };
    if (item.type === 'plain') return { ...item, value: null, note: null, link: null };
    if (item.type === 'scripture') return { ...item, note: null, link: null };
    if (item.type === 'song') {
        const songs = (item.songs ?? []).filter((s) => s.title.trim()).map(({ _key, ...s }) => ({ title: s.title.trim(), link: s.link || null }));
        return { ...item, songs, value: songs.map((s) => s.title).join(', ') || null, link: null };
    }
    return canLink(item) ? item : { ...item, link: null };
};

const remove = (list, index) => list.splice(index, 1);
const move = (list, index, delta) => {
    const target = index + delta;
    if (target < 0 || target >= list.length) return;
    const [row] = list.splice(index, 1);
    list.splice(target, 0, row);
};

const itemError = (index, field) => form.errors[`items.${index}.${field}`];
// Older flows may still have unlettered (✌) items; the rest are lettered A, B, C…
const marker = (index) => (form.items[index].section === 'before'
    ? '✌'
    : `${letter(form.items.slice(0, index).filter((i) => i.section !== 'before').length)}.`);
const itemsError = computed(() => form.errors.items);

const submit = () => {
    const strip = (rows) => rows.map(({ _key, ...row }) => row);
    form.transform((data) => ({
        ...data,
        items: strip(data.items).map(finishItem),
        ministries: strip(data.ministries),
        ministry_blocks: strip(data.ministry_blocks),
    }));
    editing.value
        ? form.put(route('admin.worship.update', props.service.id), { preserveScroll: true })
        : form.post(route('admin.worship.store'), { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout
        :title="editing ? 'Edit worship flow' : 'New worship flow'"
        :breadcrumbs="[{ label: 'Worship flow', href: route('admin.worship.index') }, { label: editing ? formatDay(service.service_date) : 'New' }]"
    >
        <template v-if="editing" #actions>
            <Button as-child variant="outline"><Link :href="route('admin.worship.poster', service.id)"><ImageDown /> Save as PNG</Link></Button>
        </template>

        <div v-if="copiedFrom" class="mb-6 flex items-center gap-2 rounded-lg border border-indigo-200 bg-accent px-4 py-3 text-sm text-accent-foreground">
            <Copy class="h-4 w-4" /> Started from the {{ copiedFrom }} service. Change the date and anything that's different.
        </div>

        <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
            <Card class="lg:sticky lg:top-24 lg:self-start">
                <CardHeader><CardTitle>Service</CardTitle></CardHeader>
                <CardContent class="space-y-5">
                    <FormField label="Date" for="service_date" :error="form.errors.service_date">
                        <Input id="service_date" v-model="form.service_date" type="date" required />
                    </FormField>
                    <FormField label="Notes for members" for="notes" :error="form.errors.notes" optional>
                        <Textarea id="notes" v-model="form.notes" rows="3" maxlength="2000" />
                    </FormField>
                </CardContent>
            </Card>

            <div class="space-y-6 lg:col-span-2">
                <p v-if="itemsError" class="rounded-lg bg-red-50 px-4 py-3 text-sm font-medium text-destructive">{{ itemsError }}</p>

                <Card>
                    <CardHeader>
                        <CardTitle>Ministry announcement</CardTitle>
                        <CardDescription>Who serves where this Sunday. Leave a name empty to show a dash.</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <ul class="space-y-2">
                            <li v-for="(m, index) in form.ministries" :key="m._key" class="flex flex-wrap items-start gap-2">
                                <div class="min-w-0 flex-1 basis-40">
                                    <Input v-model="m.role" required maxlength="60" placeholder="Role" class="h-9" :aria-label="`Ministry role ${index + 1}`" />
                                    <p v-if="form.errors[`ministries.${index}.role`]" class="mt-1 text-xs font-medium text-destructive">{{ form.errors[`ministries.${index}.role`] }}</p>
                                </div>
                                <Input v-model="m.people" maxlength="200" placeholder="Name(s)" class="h-9 min-w-0 flex-[2] basis-52" :aria-label="`People for ${m.role || 'role ' + (index + 1)}`" />
                                <div class="flex shrink-0 items-center">
                                    <Button type="button" variant="ghost" size="icon" class="h-8 w-8" :disabled="index === 0" :aria-label="`Move ${m.role || 'row'} up`" @click="move(form.ministries, index, -1)"><ArrowUp /></Button>
                                    <Button type="button" variant="ghost" size="icon" class="h-8 w-8" :disabled="index === form.ministries.length - 1" :aria-label="`Move ${m.role || 'row'} down`" @click="move(form.ministries, index, 1)"><ArrowDown /></Button>
                                    <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-destructive hover:bg-red-50 hover:text-destructive" :aria-label="`Remove ${m.role || 'row'}`" @click="remove(form.ministries, index)"><Trash2 /></Button>
                                </div>
                            </li>
                        </ul>
                        <Button type="button" variant="outline" size="sm" @click="form.ministries.push(keyed({ role: '', people: '' }))"><Plus /> Add role</Button>

                        <div class="space-y-3 border-t border-border pt-4">
                            <p class="text-sm font-medium text-foreground">Extra sections</p>
                            <div v-for="(b, index) in form.ministry_blocks" :key="b._key" class="grid gap-2 rounded-xl border border-border p-3 sm:grid-cols-[1fr_auto]">
                                <Input v-model="b.title" required maxlength="60" placeholder="Title" class="h-9 font-semibold" :aria-label="`Section title ${index + 1}`" />
                                <Button type="button" variant="ghost" size="icon" class="h-9 w-9 text-destructive hover:bg-red-50 hover:text-destructive" :aria-label="`Remove ${b.title || 'section'}`" @click="remove(form.ministry_blocks, index)"><Trash2 /></Button>
                                <Input v-model="b.body" maxlength="300" class="sm:col-span-2" :aria-label="`Text for ${b.title || 'section'}`" />
                                <Input v-model="b.note" maxlength="150" placeholder="Small note" class="sm:col-span-2" :aria-label="`Small note for ${b.title || 'section'}`" />
                                <p v-if="form.errors[`ministry_blocks.${index}.title`]" class="text-xs font-medium text-destructive sm:col-span-2">{{ form.errors[`ministry_blocks.${index}.title`] }}</p>
                            </div>
                            <Button type="button" variant="outline" size="sm" @click="form.ministry_blocks.push(keyed({ title: '', body: '', note: '' }))"><Plus /> Add section</Button>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Worship flow</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <ol class="space-y-2">
                            <li v-for="(item, index) in form.items" :key="item._key" class="rounded-xl border border-border bg-white p-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="w-7 shrink-0 text-center text-sm font-bold text-primary">{{ marker(index) }}</span>
                                    <!-- From the ministry announcement: the role is the name of the item -->
                                    <NativeSelect
                                        v-if="item.type === 'ministry'"
                                        :model-value="ministryRow(item) ? ministryRow(item).role.trim() : item.value"
                                        class="h-9 min-w-0 flex-1 basis-40 font-semibold"
                                        :aria-label="`Ministry role for item ${index + 1}`"
                                        @update:model-value="(role) => chooseRole(item, role)"
                                    >
                                        <option v-if="!item.value" value="" disabled>Choose a role…</option>
                                        <option v-if="item.value && !ministryRow(item)" :value="item.value">{{ item.value }} (not in the ministry list)</option>
                                        <option v-for="role in roles" :key="role" :value="role">{{ role }}</option>
                                        <option value="__own__">Type a name instead…</option>
                                    </NativeSelect>
                                    <template v-else>
                                        <Input v-model="item.label" required maxlength="80" placeholder="Item name" class="h-9 min-w-0 flex-1 basis-40 font-semibold" :aria-label="`Name of item ${index + 1}`" />
                                        <NativeSelect v-if="!isFixed(item)" v-model="item.type" class="h-9 w-48 shrink-0" :aria-label="`What follows item ${index + 1}`" @change="useMinistry(item)">
                                            <option v-for="(label, value) in choosableTypes" :key="value" :value="value">{{ label }}</option>
                                        </NativeSelect>
                                    </template>
                                    <div class="ml-auto flex shrink-0 items-center">
                                        <Button type="button" variant="ghost" size="icon" class="h-8 w-8" :disabled="index === 0" :aria-label="`Move item ${index + 1} up`" @click="move(form.items, index, -1)"><ArrowUp /></Button>
                                        <Button type="button" variant="ghost" size="icon" class="h-8 w-8" :disabled="index === form.items.length - 1" :aria-label="`Move item ${index + 1} down`" @click="move(form.items, index, 1)"><ArrowDown /></Button>
                                        <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-destructive hover:bg-red-50 hover:text-destructive" :aria-label="`Remove item ${index + 1}`" @click="remove(form.items, index)"><Trash2 /></Button>
                                    </div>
                                </div>
                                <p v-if="itemError(index, 'label')" class="mt-1 pl-9 text-xs font-medium text-destructive">{{ itemError(index, 'label') }}</p>

                                <!-- Name from the ministry announcement (editing it updates the ministry list too) -->
                                <div v-if="item.type === 'ministry'" class="mt-2 pl-9">
                                    <Input
                                        v-if="ministryRow(item)"
                                        :model-value="ministryRow(item).people"
                                        maxlength="200"
                                        placeholder="Name(s)"
                                        :aria-label="`Name for ${item.label || 'item ' + (index + 1)}`"
                                        @update:model-value="(v) => setPeople(item, v)"
                                    />
                                    <p v-else class="text-sm text-amber-700">Choose a role, or add it to the ministry announcement above.</p>
                                </div>
                                <!-- Opening prayer: passage, then the emcee prays -->
                                <div v-else-if="item.type === 'opening'" class="mt-2 grid gap-2 pl-9 sm:grid-cols-2">
                                    <Input v-model="item.value" maxlength="300" placeholder="Bible passage" class="text-fuchsia-700" :aria-label="`Bible passage for item ${index + 1}`" />
                                    <Input
                                        v-if="emceeRow"
                                        :model-value="emceeRow.people"
                                        maxlength="200"
                                        placeholder="Emcee"
                                        :aria-label="`Emcee who prays for item ${index + 1}`"
                                        @update:model-value="(v) => (emceeRow.people = v)"
                                    />
                                    <p v-else class="self-center text-sm text-amber-700">Add an Emcee to the ministry announcement above.</p>
                                </div>

                                <!-- Performance: group from the ministry announcement, plus the song -->
                                <div v-else-if="item.type === 'performance'" class="mt-2 grid gap-2 pl-9 sm:grid-cols-2">
                                    <Input
                                        :model-value="performanceGroup(item)"
                                        maxlength="300"
                                        placeholder="Group name"
                                        class="sm:col-span-2"
                                        :aria-label="`Group performing for item ${index + 1}`"
                                        @update:model-value="(v) => setPerformanceGroup(item, v)"
                                    />
                                    <Input v-model="item.note" maxlength="150" placeholder="Song" class="text-amber-700" :aria-label="`Song for item ${index + 1}`" />
                                    <div>
                                        <Input v-model="item.link" type="url" maxlength="500" placeholder="Link" :aria-label="`Link for item ${index + 1}`" />
                                        <p v-if="itemError(index, 'link')" class="mt-1 text-xs font-medium text-destructive">{{ itemError(index, 'link') }}</p>
                                    </div>
                                </div>

                                <!-- Bible passage: no note -->
                                <div v-else-if="item.type === 'scripture'" class="mt-2 pl-9">
                                    <Input v-model="item.value" maxlength="300" placeholder="Bible passage" class="text-fuchsia-700" :aria-label="`Bible passage for item ${index + 1}`" />
                                </div>

                                <!-- Songs: each with its own link -->
                                <div v-else-if="item.type === 'song'" class="mt-2 space-y-2 pl-9">
                                    <div v-for="(song, si) in item.songs" :key="song._key" class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]">
                                        <Input v-model="song.title" maxlength="150" :placeholder="item.songs.length > 1 ? `Song ${si + 1}` : 'Song title'" class="text-amber-700" :aria-label="`Song ${si + 1} of item ${index + 1}`" />
                                        <div>
                                            <Input v-model="song.link" type="url" maxlength="500" placeholder="Link" :aria-label="`Link for song ${si + 1} of item ${index + 1}`" />
                                            <p v-if="itemError(index, `songs.${si}.link`)" class="mt-1 text-xs font-medium text-destructive">{{ itemError(index, `songs.${si}.link`) }}</p>
                                        </div>
                                        <Button type="button" variant="ghost" size="icon" class="h-9 w-9 text-muted-foreground hover:text-destructive" :disabled="item.songs.length === 1" :aria-label="`Remove song ${si + 1}`" @click="item.songs.splice(si, 1)"><Trash2 /></Button>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <Button type="button" variant="outline" size="sm" @click="item.songs.push(blankSong())"><Plus /> Add song</Button>
                                        <Input v-model="item.note" maxlength="150" placeholder="Note" class="h-9 min-w-0 flex-1 basis-48" :aria-label="`Note for item ${index + 1}`" />
                                    </div>
                                </div>

                                <div v-else-if="item.type !== 'plain'" class="mt-2 grid gap-2 pl-9 sm:grid-cols-2">
                                    <Input v-model="item.value" maxlength="300" :placeholder="placeholder[item.type]" :class="['sm:col-span-2', item.type === 'song' ? 'text-amber-700' : '']" :aria-label="`Details of item ${index + 1}`" />
                                    <Input v-model="item.note" maxlength="150" placeholder="Note" :class="canLink(item) ? '' : 'sm:col-span-2'" :aria-label="`Note for item ${index + 1}`" />
                                    <div v-if="canLink(item)">
                                        <Input v-model="item.link" type="url" maxlength="500" placeholder="Link" :aria-label="`Link for item ${index + 1}`" />
                                        <p v-if="itemError(index, 'link')" class="mt-1 text-xs font-medium text-destructive">{{ itemError(index, 'link') }}</p>
                                    </div>
                                </div>
                            </li>
                        </ol>
                        <Button type="button" variant="outline" size="sm" @click="form.items.push(withSongs(keyed(blankItem('main'))))"><Plus /> Add item</Button>
                    </CardContent>
                </Card>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button as-child variant="outline"><Link :href="route('admin.worship.index')">Cancel</Link></Button>
                    <Button type="submit" :disabled="form.processing">
                        <Loader2 v-if="form.processing" class="animate-spin" /> {{ editing ? 'Save changes' : 'Save worship flow' }}
                    </Button>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
