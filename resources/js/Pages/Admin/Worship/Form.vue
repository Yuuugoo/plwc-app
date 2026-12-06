<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Copy, Loader2, Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { Textarea } from '@/Components/ui/textarea';
import { itemStyle } from '@/Support/worship';
import { formatDay } from '@/lib/dates';

const props = defineProps({
    service: { type: Object, default: null },
    copiedFrom: { type: String, default: null },
    itemTypes: { type: Object, required: true },
    nextSunday: { type: String, default: null },
});

const editing = computed(() => !!props.service?.id);

// A stable key per row so Vue keeps inputs in place while reordering.
let nextKey = 0;
const withKey = (item) => ({ detail: '', link: '', ...item, _key: nextKey++ });

const form = useForm({
    service_date: props.service?.service_date ?? props.nextSunday ?? '',
    title: props.service?.title ?? '',
    leader: props.service?.leader ?? '',
    notes: props.service?.notes ?? '',
    items: (props.service?.items ?? [
        { type: 'song', title: '' },
        { type: 'prayer', title: 'Opening prayer' },
        { type: 'scripture', title: '' },
        { type: 'sermon', title: '' },
        { type: 'offering', title: 'Offering' },
    ]).map(withKey),
});

const placeholders = {
    song: { title: 'Song title', detail: 'Key or artist, e.g. Key of G' },
    prayer: { title: 'e.g. Opening prayer', detail: 'Who will pray' },
    scripture: { title: 'e.g. John 3:16-18', detail: 'Reader' },
    sermon: { title: 'Sermon title', detail: 'Speaker' },
    offering: { title: 'Offering', detail: '' },
    announcements: { title: 'Announcements', detail: '' },
    other: { title: 'Title', detail: 'Details' },
};
const placeholder = (type, field) => placeholders[type]?.[field] ?? '';

const add = (type) => form.items.push(withKey({ type, title: type === 'offering' ? 'Offering' : type === 'announcements' ? 'Announcements' : '' }));
const remove = (index) => form.items.splice(index, 1);
const move = (index, delta) => {
    const target = index + delta;
    if (target < 0 || target >= form.items.length) return;
    const [item] = form.items.splice(index, 1);
    form.items.splice(target, 0, item);
};
const itemError = (index, field) => form.errors[`items.${index}.${field}`];

const submit = () => {
    form.transform((data) => ({ ...data, items: data.items.map(({ _key, ...item }) => item) }));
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
        <div v-if="copiedFrom" class="mb-6 flex items-center gap-2 rounded-lg border border-indigo-200 bg-accent px-4 py-3 text-sm text-accent-foreground">
            <Copy class="h-4 w-4" /> Started from the {{ copiedFrom }} service. Change the date and anything that's different.
        </div>

        <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
            <Card class="lg:self-start">
                <CardHeader><CardTitle>Service</CardTitle></CardHeader>
                <CardContent class="space-y-5">
                    <FormField label="Date" for="service_date" :error="form.errors.service_date">
                        <Input id="service_date" v-model="form.service_date" type="date" required />
                    </FormField>
                    <FormField label="Theme" for="title" :error="form.errors.title" optional>
                        <Input id="title" v-model="form.title" maxlength="150" placeholder="e.g. Advent: Hope" />
                    </FormField>
                    <FormField label="Worship leader" for="leader" :error="form.errors.leader" optional>
                        <Input id="leader" v-model="form.leader" maxlength="100" />
                    </FormField>
                    <FormField label="Notes for members" for="notes" :error="form.errors.notes" optional>
                        <Textarea id="notes" v-model="form.notes" rows="3" maxlength="2000" placeholder="e.g. Practice at 8:30 AM" />
                    </FormField>
                </CardContent>
            </Card>

            <div class="space-y-6 lg:col-span-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Order of service</CardTitle>
                        <CardDescription>Members see the items in this order. Links (e.g. YouTube or lyrics) open in a new tab.</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p v-if="form.errors.items" class="text-sm font-medium text-destructive">{{ form.errors.items }}</p>

                        <ol class="space-y-3">
                            <li v-for="(item, index) in form.items" :key="item._key" class="rounded-xl border border-border bg-white p-3 sm:p-4">
                                <div class="flex items-center gap-2">
                                    <span :class="['flex h-8 w-8 shrink-0 items-center justify-center rounded-lg', itemStyle(item.type).tone]">
                                        <component :is="itemStyle(item.type).icon" class="h-4 w-4" />
                                    </span>
                                    <span class="w-5 text-sm font-semibold text-muted-foreground">{{ index + 1 }}.</span>
                                    <NativeSelect v-model="item.type" class="h-9 min-w-0 flex-1 sm:max-w-[13rem]" :aria-label="`Type of item ${index + 1}`">
                                        <option v-for="(label, value) in itemTypes" :key="value" :value="value">{{ label }}</option>
                                    </NativeSelect>
                                    <div class="ml-auto flex shrink-0 items-center">
                                        <Button type="button" variant="ghost" size="icon" class="h-8 w-8" :disabled="index === 0" :aria-label="`Move item ${index + 1} up`" @click="move(index, -1)"><ArrowUp /></Button>
                                        <Button type="button" variant="ghost" size="icon" class="h-8 w-8" :disabled="index === form.items.length - 1" :aria-label="`Move item ${index + 1} down`" @click="move(index, 1)"><ArrowDown /></Button>
                                        <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-destructive hover:bg-red-50 hover:text-destructive" :aria-label="`Remove item ${index + 1}`" @click="remove(index)"><Trash2 /></Button>
                                    </div>
                                </div>
                                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <Input v-model="item.title" required maxlength="150" :placeholder="placeholder(item.type, 'title')" :aria-label="`Title of item ${index + 1}`" />
                                        <p v-if="itemError(index, 'title')" class="mt-1 text-xs font-medium text-destructive">{{ itemError(index, 'title') }}</p>
                                    </div>
                                    <Input v-model="item.detail" maxlength="150" :placeholder="placeholder(item.type, 'detail') || 'Details (optional)'" :aria-label="`Details of item ${index + 1}`" />
                                    <div class="sm:col-span-2">
                                        <Input v-model="item.link" type="url" maxlength="500" placeholder="Link (optional), e.g. https://youtu.be/…" :aria-label="`Link for item ${index + 1}`" />
                                        <p v-if="itemError(index, 'link')" class="mt-1 text-xs font-medium text-destructive">{{ itemError(index, 'link') }}</p>
                                    </div>
                                </div>
                            </li>
                        </ol>

                        <div class="flex flex-wrap gap-2 pt-1">
                            <span class="w-full text-xs font-medium text-muted-foreground">Add:</span>
                            <Button v-for="(label, value) in itemTypes" :key="value" type="button" variant="outline" size="sm" @click="add(value)">
                                <Plus /> {{ label }}
                            </Button>
                        </div>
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
