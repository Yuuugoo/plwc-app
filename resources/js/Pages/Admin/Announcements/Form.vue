<script setup>
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import AnnouncementCard from '@/Components/Members/AnnouncementCard.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { toLocalInput } from '@/lib/dates';
import { cn } from '@/lib/utils';

const props = defineProps({ announcement: { type: Object, default: null } });
const editing = computed(() => !!props.announcement);

const initialPublish = { draft: 'draft', scheduled: 'schedule' }[props.announcement?.status] ?? 'now';

const form = useForm({
    title: props.announcement?.title ?? '',
    body: props.announcement?.body ?? '',
    is_pinned: props.announcement?.is_pinned ?? false,
    publish: initialPublish,
    published_at: props.announcement?.status === 'scheduled' ? toLocalInput(props.announcement.published_at) : '',
    expires_at: toLocalInput(props.announcement?.expires_at),
});

const publishOptions = [
    { value: 'now', label: 'Publish now', hint: 'Members see it right away.' },
    { value: 'schedule', label: 'Schedule', hint: 'Goes live at a time you choose.' },
    { value: 'draft', label: 'Save as draft', hint: 'Only admins can see it.' },
];

const me = usePage().props.auth.user;
const preview = computed(() => ({
    title: form.title || 'Your title',
    body: form.body || 'Your message will appear here.',
    is_pinned: form.is_pinned,
    published_at: new Date().toISOString(),
    author: me.name,
    author_avatar: me.avatar_url,
}));

const submit = () => {
    const data = { preserveScroll: true };
    editing.value
        ? form.put(route('admin.announcements.update', props.announcement.id), data)
        : form.post(route('admin.announcements.store'), data);
};
</script>

<template>
    <AuthenticatedLayout
        :title="editing ? 'Edit announcement' : 'New announcement'"
        :breadcrumbs="[{ label: 'Announcements', href: route('admin.announcements.index') }, { label: editing ? announcement.title : 'New' }]"
    >
        <form class="grid gap-6 lg:grid-cols-5" @submit.prevent="submit">
            <div class="space-y-6 lg:col-span-3">
                <Card>
                    <CardContent class="space-y-5 pt-5 sm:pt-6">
                        <FormField label="Title" for="title" :error="form.errors.title">
                            <Input id="title" v-model="form.title" required maxlength="150" placeholder="e.g. Christmas service schedule" />
                        </FormField>
                        <FormField label="Message" for="body" :error="form.errors.body" :hint="`Plain text. Line breaks are kept. ${form.body.length}/5000`">
                            <Textarea id="body" v-model="form.body" rows="8" required maxlength="5000" />
                        </FormField>
                        <label class="flex items-start gap-3 rounded-lg border border-border p-3">
                            <input v-model="form.is_pinned" type="checkbox" class="mt-0.5 rounded border-input text-primary focus:ring-ring" />
                            <span>
                                <span class="block text-sm font-medium text-foreground">Pin to top</span>
                                <span class="block text-xs text-muted-foreground">Pinned announcements stay above newer ones.</span>
                            </span>
                        </label>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle>Publishing</CardTitle></CardHeader>
                    <CardContent class="space-y-5">
                        <div class="grid gap-2 sm:grid-cols-3" role="radiogroup" aria-label="When to publish">
                            <label
                                v-for="option in publishOptions"
                                :key="option.value"
                                :class="cn('cursor-pointer rounded-lg border p-3 transition', form.publish === option.value ? 'border-primary bg-accent' : 'border-border hover:bg-muted')"
                            >
                                <input v-model="form.publish" type="radio" name="publish" :value="option.value" class="sr-only" />
                                <span class="block text-sm font-semibold text-foreground">{{ option.label }}</span>
                                <span class="mt-0.5 block text-xs text-muted-foreground">{{ option.hint }}</span>
                            </label>
                        </div>
                        <FormField v-if="form.publish === 'schedule'" label="Publish at" for="published_at" :error="form.errors.published_at">
                            <Input id="published_at" v-model="form.published_at" type="datetime-local" required />
                        </FormField>
                        <FormField label="Hide after" for="expires_at" :error="form.errors.expires_at" hint="Optional. Useful for reminders about a specific date." optional>
                            <Input id="expires_at" v-model="form.expires_at" type="datetime-local" />
                        </FormField>
                    </CardContent>
                </Card>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button as-child variant="outline"><Link :href="route('admin.announcements.index')">Cancel</Link></Button>
                    <Button type="submit" :disabled="form.processing">
                        <Loader2 v-if="form.processing" class="animate-spin" />
                        {{ form.publish === 'draft' ? 'Save draft' : form.publish === 'schedule' ? 'Schedule' : editing ? 'Save changes' : 'Publish' }}
                    </Button>
                </div>
            </div>

            <div class="lg:col-span-2">
                <p class="mb-2 text-sm font-medium text-muted-foreground">Preview</p>
                <AnnouncementCard :announcement="preview" class="lg:sticky lg:top-24" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
