<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Info, Loader2, Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';

const props = defineProps({ minute: { type: Object, default: null } });
const editing = computed(() => !!props.minute);

const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Manila' }).format(new Date());

let nextKey = 0;
const withKey = (item) => ({ task: '', owner: '', due_date: '', done: false, ...item, owner: item.owner ?? '', due_date: item.due_date ?? '', _key: nextKey++ });

const form = useForm({
    meeting_date: props.minute?.meeting_date ?? today,
    title: props.minute?.title ?? '',
    location: props.minute?.location ?? '',
    attendees: props.minute?.attendees ?? '',
    discussion: props.minute?.discussion ?? '',
    decisions: props.minute?.decisions ?? '',
    action_items: (props.minute?.action_items ?? []).map(withKey),
});

const addAction = () => form.action_items.push(withKey({}));
const removeAction = (index) => form.action_items.splice(index, 1);
const itemError = (index, field) => form.errors[`action_items.${index}.${field}`];

const submit = () => {
    form.transform((data) => ({ ...data, action_items: data.action_items.map(({ _key, ...item }) => item) }));
    editing.value
        ? form.put(route('admin.minutes.update', props.minute.id), { preserveScroll: true })
        : form.post(route('admin.minutes.store'), { preserveScroll: true });
};
</script>

<template>
    <AuthenticatedLayout
        :title="editing ? 'Edit minutes' : 'New minutes'"
        :breadcrumbs="[{ label: 'Meeting minutes', href: route('admin.minutes.index') }, ...(editing ? [{ label: minute.title, href: route('admin.minutes.show', minute.id) }] : []), { label: editing ? 'Edit' : 'New' }]"
    >
        <div v-if="editing && minute.status === 'approved'" class="mb-6 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <Info class="mt-0.5 h-4 w-4 shrink-0" />
            These minutes were approved by {{ minute.approved_by || 'a former officer' }}. Saving changes sends them back for review.
        </div>

        <form class="mx-auto max-w-4xl space-y-6" @submit.prevent="submit">
            <Card>
                <CardContent class="space-y-5 pt-5 sm:pt-6">
                    <div class="grid gap-5 sm:grid-cols-3">
                        <FormField label="Meeting date" for="meeting_date" :error="form.errors.meeting_date">
                            <Input id="meeting_date" v-model="form.meeting_date" type="date" required />
                        </FormField>
                        <FormField label="Meeting" for="title" :error="form.errors.title" class="sm:col-span-2">
                            <Input id="title" v-model="form.title" required maxlength="150" placeholder="e.g. Officers' monthly meeting" />
                        </FormField>
                    </div>
                    <FormField label="Location" for="location" :error="form.errors.location" optional>
                        <Input id="location" v-model="form.location" maxlength="150" placeholder="e.g. Church office or Zoom" />
                    </FormField>
                    <FormField label="Attendees" for="attendees" :error="form.errors.attendees" hint="Names separated by commas or one per line." optional>
                        <Textarea id="attendees" v-model="form.attendees" rows="2" maxlength="2000" />
                    </FormField>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="space-y-5 pt-5 sm:pt-6">
                    <FormField label="Discussion" for="discussion" :error="form.errors.discussion" hint="Agenda items and what was discussed. Line breaks are kept." optional>
                        <Textarea id="discussion" v-model="form.discussion" rows="10" maxlength="20000" />
                    </FormField>
                    <FormField label="Decisions" for="decisions" :error="form.errors.decisions" hint="Motions passed and agreements, one per line." optional>
                        <Textarea id="decisions" v-model="form.decisions" rows="4" maxlength="10000" />
                    </FormField>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Action items</CardTitle>
                    <CardDescription>Tasks agreed in the meeting. They can be ticked off later without needing a new approval.</CardDescription>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div v-for="(item, index) in form.action_items" :key="item._key" class="grid gap-2 rounded-xl border border-border p-3 sm:grid-cols-[1fr_11rem_10rem_auto] sm:items-start">
                        <div>
                            <Input v-model="item.task" required maxlength="255" placeholder="Task" :aria-label="`Task ${index + 1}`" />
                            <p v-if="itemError(index, 'task')" class="mt-1 text-xs font-medium text-destructive">{{ itemError(index, 'task') }}</p>
                        </div>
                        <Input v-model="item.owner" maxlength="100" placeholder="Who" :aria-label="`Person responsible for task ${index + 1}`" />
                        <Input v-model="item.due_date" type="date" :aria-label="`Due date for task ${index + 1}`" />
                        <Button type="button" variant="ghost" size="icon" class="justify-self-end text-destructive hover:bg-red-50 hover:text-destructive" :aria-label="`Remove task ${index + 1}`" @click="removeAction(index)"><Trash2 /></Button>
                    </div>
                    <Button type="button" variant="outline" size="sm" @click="addAction"><Plus /> Add action item</Button>
                </CardContent>
            </Card>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button as-child variant="outline"><Link :href="editing ? route('admin.minutes.show', minute.id) : route('admin.minutes.index')">Cancel</Link></Button>
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="animate-spin" /> {{ editing ? 'Save changes' : 'Save and send for review' }}
                </Button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
