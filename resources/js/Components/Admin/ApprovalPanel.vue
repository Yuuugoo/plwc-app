<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { CircleCheck, Clock, Loader2 } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { confirm } from '@/Components/ui/alert-dialog';
import { formatDateTime } from '@/lib/dates';
import { cn } from '@/lib/utils';

/**
 * Shows "Needs review" / "Approved by X on date" and, for reviewers, an
 * Approve button. `thing` is used in wording, e.g. "these minutes".
 */
const props = defineProps({
    record: { type: Object, required: true }, // { status, approved_by, approved_at }
    approveUrl: { type: String, required: true },
    canApprove: { type: Boolean, default: false },
    thing: { type: String, default: 'this' },
    editedNote: { type: String, default: '' },
});

const busy = ref(false);
const approve = async () => {
    const ok = await confirm({
        title: `Approve ${props.thing}?`,
        description: 'Your name and today\'s date will be recorded. If anything is changed later, it comes back to you for review.',
        confirmText: 'Approve',
    });
    if (!ok) return;
    busy.value = true;
    router.post(props.approveUrl, {}, { preserveScroll: true, onFinish: () => (busy.value = false) });
};
</script>

<template>
    <div
        :class="cn(
            'flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center',
            record.status === 'approved' ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50',
        )"
    >
        <div class="flex min-w-0 flex-1 items-start gap-3">
            <CircleCheck v-if="record.status === 'approved'" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
            <Clock v-else class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <div class="min-w-0 text-sm">
                <template v-if="record.status === 'approved'">
                    <p class="font-semibold text-emerald-900">Approved by {{ record.approved_by || 'a former officer' }}</p>
                    <p class="text-emerald-800">{{ formatDateTime(record.approved_at, { year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit' }) }}</p>
                </template>
                <template v-else>
                    <p class="font-semibold text-amber-900">Needs review</p>
                    <p class="text-amber-800">
                        {{ canApprove ? `Check ${thing} and approve when it's correct.` : 'Waiting for the president or vice president to approve.' }}
                    </p>
                </template>
                <p v-if="editedNote" class="mt-1 text-xs text-muted-foreground">{{ editedNote }}</p>
            </div>
        </div>
        <Button v-if="canApprove && record.status !== 'approved'" class="shrink-0" :disabled="busy" @click="approve">
            <Loader2 v-if="busy" class="animate-spin" /><CircleCheck v-else /> Approve
        </Button>
    </div>
</template>
