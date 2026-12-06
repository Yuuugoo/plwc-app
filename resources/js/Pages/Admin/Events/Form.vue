<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormField from '@/Components/Admin/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { toLocalInput } from '@/lib/dates';

const props = defineProps({ event: { type: Object, default: null } });
const editing = computed(() => !!props.event);

const form = useForm({
    title: props.event?.title ?? '',
    description: props.event?.description ?? '',
    location: props.event?.location ?? '',
    starts_at: toLocalInput(props.event?.starts_at),
    ends_at: toLocalInput(props.event?.ends_at),
    is_public: props.event?.is_public ?? false,
});

const submit = () => {
    editing.value
        ? form.put(route('admin.events.update', props.event.id), { preserveScroll: true })
        : form.post(route('admin.events.store'), { preserveScroll: true });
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
                    <label class="flex items-start gap-3 rounded-lg border border-border p-3">
                        <input v-model="form.is_public" type="checkbox" class="mt-0.5 rounded border-input text-primary focus:ring-ring" />
                        <span>
                            <span class="block text-sm font-medium text-foreground">Also show on the public website</span>
                            <span class="block text-xs text-muted-foreground">Leave off for members-only events. (The public Events page will start using this in the next update.)</span>
                        </span>
                    </label>
                </CardContent>
            </Card>

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button as-child variant="outline"><Link :href="route('admin.events.index')">Cancel</Link></Button>
                <Button type="submit" :disabled="form.processing">
                    <Loader2 v-if="form.processing" class="animate-spin" /> {{ editing ? 'Save changes' : 'Add event' }}
                </Button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
