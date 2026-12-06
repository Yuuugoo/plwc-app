<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { CalendarDays, EllipsisVertical, MapPin, Pencil, Printer, Trash2, Users } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ApprovalPanel from '@/Components/Admin/ApprovalPanel.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { confirm } from '@/Components/ui/alert-dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';
import { formatDateTime, formatDay } from '@/lib/dates';
import { cn } from '@/lib/utils';

const props = defineProps({ minute: Object });

const can = computed(() => usePage().props.auth.can);
const canWrite = computed(() => !!can.value['write notes']);

const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Manila' }).format(new Date());
const overdue = (item) => !item.done && item.due_date && item.due_date < today;

const print = () => window.print();
const toggle = (index) => router.patch(route('admin.minutes.actions.toggle', [props.minute.id, index]), {}, { preserveScroll: true });

const destroy = async () => {
    if (await confirm({ title: `Delete "${props.minute.title}"?`, description: 'These minutes will be permanently deleted.', confirmText: 'Delete', destructive: true })) {
        router.delete(route('admin.minutes.destroy', props.minute.id));
    }
};

const editedNote = computed(() => {
    const who = props.minute.editor || props.minute.author;
    return who ? `Last saved by ${who}, ${formatDateTime(props.minute.updated_at, { year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })}` : '';
});
</script>

<template>
    <AuthenticatedLayout
        :title="minute.title"
        :breadcrumbs="[{ label: 'Meeting minutes', href: route('admin.minutes.index') }, { label: formatDay(minute.meeting_date) }]"
    >
        <template #actions>
            <Button variant="outline" class="print:hidden" @click="print"><Printer /> Print</Button>
            <template v-if="canWrite">
                <Button as-child class="print:hidden"><Link :href="route('admin.minutes.edit', minute.id)"><Pencil /> Edit</Link></Button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost" size="icon" class="print:hidden" aria-label="More actions"><EllipsisVertical /></Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="min-w-[10rem]">
                        <DropdownMenuItem destructive @select="destroy"><Trash2 /> Delete</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </template>
        </template>

        <div class="mx-auto max-w-4xl space-y-6">
            <ApprovalPanel
                :record="minute"
                :approve-url="route('admin.minutes.approve', minute.id)"
                :can-approve="!!can['review notes']"
                thing="these minutes"
                :edited-note="editedNote"
            />

            <Card>
                <CardContent class="space-y-3 pt-5 text-sm sm:pt-6">
                    <p class="flex items-center gap-2 text-foreground"><CalendarDays class="h-4 w-4 text-muted-foreground" />{{ formatDay(minute.meeting_date, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}</p>
                    <p v-if="minute.location" class="flex items-center gap-2 text-foreground"><MapPin class="h-4 w-4 text-muted-foreground" />{{ minute.location }}</p>
                    <div v-if="minute.attendees" class="flex items-start gap-2 text-foreground">
                        <Users class="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />
                        <p class="whitespace-pre-line">{{ minute.attendees }}</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Discussion</CardTitle></CardHeader>
                <CardContent>
                    <p class="whitespace-pre-line text-[15px] leading-relaxed text-foreground">{{ minute.discussion || '—' }}</p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Decisions</CardTitle></CardHeader>
                <CardContent>
                    <p class="whitespace-pre-line text-[15px] leading-relaxed text-foreground">{{ minute.decisions || '—' }}</p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Action items</CardTitle></CardHeader>
                <CardContent>
                    <ul v-if="minute.action_items.length" class="divide-y divide-border">
                        <li v-for="(item, index) in minute.action_items" :key="index" class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                            <input
                                type="checkbox"
                                :checked="item.done"
                                class="mt-0.5 h-5 w-5 shrink-0 rounded border-input text-primary focus:ring-ring print:hidden"
                                :aria-label="`Mark '${item.task}' as ${item.done ? 'not done' : 'done'}`"
                                @change="toggle(index)"
                            />
                            <div class="min-w-0 flex-1">
                                <p :class="cn('text-foreground', item.done && 'text-muted-foreground line-through')">{{ item.task }}</p>
                                <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs text-muted-foreground">
                                    <span v-if="item.owner">{{ item.owner }}</span>
                                    <span v-if="item.due_date" :class="overdue(item) && 'font-semibold text-red-600'">Due {{ formatDay(item.due_date) }}{{ overdue(item) ? ' · overdue' : '' }}</span>
                                    <span v-if="item.done" class="text-emerald-700">Done</span>
                                </p>
                            </div>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">No action items.</p>
                </CardContent>
            </Card>
        </div>
    </AuthenticatedLayout>
</template>
