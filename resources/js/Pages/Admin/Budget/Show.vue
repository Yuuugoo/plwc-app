<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { ClipboardPaste, Download, EllipsisVertical, Loader2, Plus, Save, Trash2, TrendingDown, TrendingUp, Scale } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ApprovalPanel from '@/Components/Admin/ApprovalPanel.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { confirm } from '@/Components/ui/alert-dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu';
import { Textarea } from '@/Components/ui/textarea';
import { toast } from '@/Components/ui/sonner';
import { downloadXlsx } from '@/lib/xlsx';
import { formatDateTime } from '@/lib/dates';
import { cn } from '@/lib/utils';
import { KINDS, MONTHS, budgetSheet, formatCell, formatMoney, lineNumbers, netOf, parseAmount, sumLines } from '@/Support/budget';

const props = defineProps({ budget: Object, previousYears: Array });

const page = usePage();
const canEdit = computed(() => !!page.props.auth.can['edit budget']);
const canApprove = computed(() => !!page.props.auth.can['review budget']);

// ---- Editable state (amounts are kept as the text the treasurer typed) ----
let nextKey = 0;
const toRow = (line) => ({
    _key: nextKey++,
    kind: line.kind,
    category: line.category ?? '',
    name: line.name,
    budgeted: line.budgeted ? String(line.budgeted) : '',
    actuals: line.actuals.map((v) => (v ? String(v) : '')),
});
const rows = ref([]);
const notes = ref('');
const load = () => {
    rows.value = props.budget.lines.map(toRow);
    notes.value = props.budget.notes ?? '';
};
load();
watch(() => props.budget, load);

/** What would be saved, in the order the server stores it (income, then expenses). */
const payload = computed(() => ({
    notes: notes.value.trim(),
    lines: KINDS.flatMap((k) => rows.value.filter((r) => r.kind === k.key)).map((r) => ({
        kind: r.kind,
        category: r.category.trim(),
        name: r.name.trim(),
        budgeted: parseAmount(r.budgeted),
        actuals: r.actuals.map(parseAmount),
    })),
}));
const baseline = computed(() => JSON.stringify({
    notes: (props.budget.notes ?? '').trim(),
    lines: KINDS.flatMap((k) => props.budget.lines.filter((l) => l.kind === k.key)).map((l) => ({
        kind: l.kind, category: (l.category ?? '').trim(), name: l.name.trim(), budgeted: l.budgeted, actuals: l.actuals,
    })),
}));
const dirty = computed(() => JSON.stringify(payload.value) !== baseline.value);

const rowsOf = (kind) => rows.value.filter((r) => r.kind === kind);
const totals = computed(() => {
    const income = sumLines(rowsOf('income'));
    const expense = sumLines(rowsOf('expense'));
    return { income, expense, net: netOf(income, expense) };
});

const invalid = (value) => !Number.isFinite(parseAmount(value));
const hasInvalid = computed(() => rows.value.some((r) => invalid(r.budgeted) || r.actuals.some(invalid) || !r.name.trim()));

// ---- Row actions ----
const addRow = async (kind) => {
    rows.value.push(toRow({ kind, category: '', name: '', budgeted: 0, actuals: Array(12).fill(0) }));
    await new Promise((r) => setTimeout(r));
    const inputs = document.querySelectorAll(`[data-kind="${kind}"][data-col="name"]`);
    inputs[inputs.length - 1]?.focus();
};
const removeRow = async (row) => {
    const hasAmounts = parseAmount(row.budgeted) || row.actuals.some((v) => parseAmount(v));
    if (hasAmounts && !(await confirm({ title: `Remove "${row.name || 'this line'}"?`, description: 'Its amounts will be removed when you save.', confirmText: 'Remove', destructive: true }))) return;
    rows.value.splice(rows.value.indexOf(row), 1);
};

// ---- Keyboard: Enter / ↑ / ↓ move between rows in the same column ----
const onKey = (event) => {
    const el = event.target;
    if (!['Enter', 'ArrowDown', 'ArrowUp'].includes(event.key) || !el.dataset.col) return;
    const all = [...document.querySelectorAll(`[data-col="${el.dataset.col}"]`)];
    const target = all[all.indexOf(el) + (event.key === 'ArrowUp' ? -1 : 1)];
    event.preventDefault();
    if (target) { target.focus(); target.select?.(); }
};

/** Paste a block copied from Excel / Google Sheets, starting at this cell. */
const onPaste = (event, row, colIndex) => {
    const text = event.clipboardData?.getData('text/plain') ?? '';
    if (!/[\t\n]/.test(text.trim())) return; // single value: normal paste
    event.preventDefault();
    const block = text.replace(/\r/g, '').replace(/\n$/, '').split('\n').map((line) => line.split('\t'));
    const section = rowsOf(row.kind);
    const start = section.indexOf(row);
    let filled = 0;
    block.forEach((values, r) => {
        const target = section[start + r];
        if (!target) return;
        values.forEach((value, c) => {
            const col = colIndex + c; // 0 = budget, 1..12 = months
            if (col > 12) return;
            const clean = value.trim();
            if (col === 0) target.budgeted = clean; else target.actuals[col - 1] = clean;
            filled++;
        });
    });
    const skipped = block.length - Math.min(block.length, section.length - start);
    toast.success(`Pasted ${filled} cells.` + (skipped ? ` ${skipped} row(s) didn't fit; add lines first.` : ''));
};

// ---- Save ----
const saving = ref(false);
const errors = ref({});
const save = () => {
    if (hasInvalid.value) {
        toast.error('Some cells need fixing: every line needs a name and amounts must be numbers.');
        return;
    }
    saving.value = true;
    router.put(route('admin.budget.update', props.budget.year), payload.value, {
        preserveScroll: true,
        onSuccess: () => (errors.value = {}),
        onError: (e) => { errors.value = e; toast.error(Object.values(e)[0]); },
        onFinish: () => (saving.value = false),
    });
};
const onSaveShortcut = (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's' && canEdit.value) {
        event.preventDefault();
        if (dirty.value && !saving.value) save();
    }
};

// Warn before leaving with unsaved changes.
let removeGuard;
const beforeUnload = (event) => { if (dirty.value) { event.preventDefault(); event.returnValue = ''; } };
onMounted(() => {
    window.addEventListener('beforeunload', beforeUnload);
    window.addEventListener('keydown', onSaveShortcut);
    removeGuard = router.on('before', (event) => {
        const leaving = event.detail.visit.method === 'get';
        if (leaving && dirty.value && !window.confirm('You have unsaved changes to the budget. Leave without saving?')) return false;
    });
});
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', beforeUnload);
    window.removeEventListener('keydown', onSaveShortcut);
    removeGuard?.();
});

const destroy = async () => {
    if (await confirm({ title: `Delete the ${props.budget.year} budget?`, description: 'Every line and monthly amount in this sheet will be deleted. This can\'t be undone.', confirmText: 'Delete', destructive: true })) {
        rows.value = props.budget.lines.map(toRow); // clear "unsaved" so the guard doesn't ask
        notes.value = props.budget.notes ?? '';
        router.delete(route('admin.budget.destroy', props.budget.year));
    }
};

// ---- Export ----
const exportExcel = () => {
    const b = props.budget;
    const status = b.status === 'approved'
        ? `Approved by ${b.approved_by ?? 'a former officer'} on ${formatDateTime(b.approved_at, { year: 'numeric', month: 'long', day: 'numeric' })}`
        : 'Needs review (not yet approved)';
    const exported = formatDateTime(new Date().toISOString(), { year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    downloadXlsx(`PLWC-budget-${b.year}.xlsx`, budgetSheet({
        year: b.year,
        lines: payload.value.lines,
        statusText: `${status} · Exported ${exported}` + (dirty.value ? ' · Includes unsaved changes' : ''),
    }));
};

const editedNote = computed(() => props.budget.editor
    ? `Last saved by ${props.budget.editor}, ${formatDateTime(props.budget.updated_at, { year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })}`
    : '');

const summary = computed(() => [
    { label: 'Income received', actual: totals.value.income.total, budget: totals.value.income.budgeted, icon: TrendingUp, tone: 'bg-emerald-100 text-emerald-700' },
    { label: 'Expenses paid', actual: totals.value.expense.total, budget: totals.value.expense.budgeted, icon: TrendingDown, tone: 'bg-rose-100 text-rose-700' },
    { label: 'Net', actual: totals.value.net.total, budget: totals.value.net.budgeted, icon: Scale, tone: 'bg-indigo-100 text-indigo-700', signed: true },
]);
const pct = (actual, budget) => (budget > 0 ? Math.min(100, Math.round((actual / budget) * 100)) : 0);

const cellInput = 'h-9 w-full min-w-0 rounded-md border border-transparent bg-transparent px-2 text-right text-sm tabular-nums text-foreground outline-none transition placeholder:text-muted-foreground/50 hover:border-border focus:border-ring focus:bg-white focus:ring-2 focus:ring-ring/30';
</script>

<template>
    <AuthenticatedLayout
        :title="`Budget ${budget.year}`"
        :breadcrumbs="[{ label: 'Budget', href: route('admin.budget.index') }, { label: String(budget.year) }]"
    >
        <template #actions>
            <Button variant="outline" @click="exportExcel"><Download /> Excel</Button>
            <template v-if="canEdit">
                <Button :disabled="!dirty || saving" @click="save">
                    <Loader2 v-if="saving" class="animate-spin" /><Save v-else /> {{ dirty ? 'Save' : 'Saved' }}
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost" size="icon" aria-label="More actions"><EllipsisVertical /></Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="min-w-[12rem]">
                        <DropdownMenuItem destructive @select="destroy"><Trash2 /> Delete this year</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </template>
        </template>

        <div class="space-y-6">
            <ApprovalPanel
                :record="budget"
                :approve-url="route('admin.budget.approve', budget.year)"
                :can-approve="canApprove && !dirty"
                :thing="`the ${budget.year} budget`"
                :edited-note="editedNote"
            />

            <div class="grid gap-3 sm:grid-cols-3">
                <Card v-for="s in summary" :key="s.label">
                    <CardContent class="p-4 sm:p-5">
                        <div class="flex items-center gap-3">
                            <span :class="['flex h-9 w-9 shrink-0 items-center justify-center rounded-lg', s.tone]"><component :is="s.icon" class="h-[18px] w-[18px]" /></span>
                            <p class="text-sm font-medium text-muted-foreground">{{ s.label }}</p>
                        </div>
                        <p :class="['mt-3 text-2xl font-bold tabular-nums', s.signed && s.actual < 0 ? 'text-red-600' : 'text-foreground']">₱ {{ formatMoney(s.actual) }}</p>
                        <p class="mt-0.5 text-xs text-muted-foreground">of ₱ {{ formatMoney(s.budget) }} budgeted<template v-if="!s.signed && s.budget > 0"> · {{ pct(s.actual, s.budget) }}%</template></p>
                        <div v-if="!s.signed" class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full bg-primary transition-all" :style="{ width: pct(s.actual, s.budget) + '%' }" />
                        </div>
                    </CardContent>
                </Card>
            </div>

            <p v-if="canEdit" class="flex items-start gap-2 text-xs text-muted-foreground">
                <ClipboardPaste class="mt-px h-4 w-4 shrink-0" />
                Type amounts in pesos. Enter or ↑/↓ moves between rows, Ctrl+S saves. You can also paste a block of cells copied from Excel or Google Sheets.
            </p>

            <Card class="overflow-hidden">
                <!-- relative: keeps absolutely positioned children (sr-only labels) inside the scroll box -->
                <div class="relative overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-border bg-muted/60 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                <th class="sticky left-0 z-10 min-w-[13rem] bg-slate-100 px-3 py-2.5 text-left">Item</th>
                                <th class="min-w-[7.5rem] bg-indigo-50 px-2 py-2.5 text-right text-indigo-900">Budget</th>
                                <th v-for="m in MONTHS" :key="m" class="min-w-[6.5rem] px-2 py-2.5 text-right">{{ m }}</th>
                                <th class="min-w-[7.5rem] px-2 py-2.5 text-right">Total</th>
                                <th class="min-w-[7.5rem] px-3 py-2.5 text-right">Remaining</th>
                                <th v-if="canEdit" class="w-10"><span class="sr-only">Remove</span></th>
                            </tr>
                        </thead>
                        <tbody v-for="kind in KINDS" :key="kind.key">
                            <tr class="border-b border-border">
                                <th :colspan="canEdit ? 17 : 16" class="sticky left-0 bg-white px-3 pb-1.5 pt-4 text-left text-sm font-bold text-foreground">
                                    <span :class="['mr-2 inline-block h-2 w-2 rounded-full', kind.key === 'income' ? 'bg-emerald-500' : 'bg-rose-500']" />{{ kind.label }}
                                </th>
                            </tr>
                            <tr v-for="row in rowsOf(kind.key)" :key="row._key" class="group border-b border-border/70 hover:bg-slate-50/80">
                                <td class="sticky left-0 z-10 bg-white px-2 py-1 group-hover:bg-slate-50">
                                    <template v-if="canEdit">
                                        <input
                                            v-model="row.name"
                                            :data-kind="kind.key" data-col="name"
                                            :class="cn(cellInput, 'h-8 text-left font-medium', !row.name.trim() && 'border-red-300 bg-red-50')"
                                            placeholder="Line name" maxlength="120" :aria-label="`${kind.label} line name`" @keydown="onKey"
                                        />
                                        <input
                                            v-model="row.category"
                                            data-col="category"
                                            :class="cn(cellInput, 'h-6 text-left text-xs text-muted-foreground')"
                                            placeholder="Category" maxlength="80" :aria-label="`Category for ${row.name || 'line'}`" @keydown="onKey"
                                        />
                                    </template>
                                    <div v-else class="px-1 py-1">
                                        <p class="font-medium text-foreground">{{ row.name }}</p>
                                        <p v-if="row.category" class="text-xs text-muted-foreground">{{ row.category }}</p>
                                    </div>
                                </td>
                                <td class="bg-indigo-50/50 px-1 py-1">
                                    <input
                                        v-if="canEdit" v-model="row.budgeted" inputmode="decimal" data-col="c0"
                                        :class="cn(cellInput, 'font-semibold', invalid(row.budgeted) && 'border-red-400 bg-red-50')"
                                        :aria-label="`Budget for ${row.name}`" @keydown="onKey" @paste="onPaste($event, row, 0)"
                                    />
                                    <span v-else class="block px-2 text-right font-semibold tabular-nums">{{ formatCell(parseAmount(row.budgeted)) }}</span>
                                </td>
                                <td v-for="(m, i) in MONTHS" :key="m" class="px-1 py-1">
                                    <input
                                        v-if="canEdit" v-model="row.actuals[i]" inputmode="decimal" :data-col="`c${i + 1}`"
                                        :class="cn(cellInput, invalid(row.actuals[i]) && 'border-red-400 bg-red-50')"
                                        :aria-label="`${m} actual for ${row.name}`" @keydown="onKey" @paste="onPaste($event, row, i + 1)"
                                    />
                                    <span v-else class="block px-2 text-right tabular-nums">{{ formatCell(parseAmount(row.actuals[i])) }}</span>
                                </td>
                                <td class="px-2 py-1 text-right font-semibold tabular-nums">{{ formatMoney(lineNumbers(row).total) }}</td>
                                <td :class="['px-3 py-1 text-right tabular-nums', kind.key === 'expense' && lineNumbers(row).remaining < 0 ? 'font-semibold text-red-600' : 'text-muted-foreground']">
                                    {{ formatMoney(lineNumbers(row).remaining) }}
                                </td>
                                <td v-if="canEdit" class="px-1 py-1">
                                    <Button variant="ghost" size="icon" class="h-8 w-8 text-muted-foreground hover:bg-red-50 hover:text-destructive" :aria-label="`Remove ${row.name || 'line'}`" @click="removeRow(row)"><Trash2 /></Button>
                                </td>
                            </tr>
                            <tr v-if="!rowsOf(kind.key).length" class="border-b border-border/70">
                                <td :colspan="canEdit ? 17 : 16" class="sticky left-0 px-4 py-3 text-sm text-muted-foreground">No {{ kind.label.toLowerCase() }} lines.</td>
                            </tr>
                            <tr v-if="canEdit">
                                <td :colspan="canEdit ? 17 : 16" class="sticky left-0 px-2 py-1.5">
                                    <Button variant="ghost" size="sm" class="text-primary" @click="addRow(kind.key)"><Plus /> {{ kind.addLabel }}</Button>
                                </td>
                            </tr>
                            <tr class="border-y-2 border-border bg-slate-50 font-semibold">
                                <td class="sticky left-0 z-10 bg-slate-50 px-3 py-2.5 text-foreground">{{ kind.totalLabel }}</td>
                                <td class="bg-indigo-50 px-3 py-2.5 text-right tabular-nums">{{ formatMoney(totals[kind.key].budgeted) }}</td>
                                <td v-for="(v, i) in totals[kind.key].actuals" :key="i" class="px-3 py-2.5 text-right tabular-nums">{{ formatCell(v) }}</td>
                                <td class="px-2 py-2.5 text-right tabular-nums">{{ formatMoney(totals[kind.key].total) }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ formatMoney(totals[kind.key].remaining) }}</td>
                                <td v-if="canEdit" />
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-indigo-600 font-bold text-white">
                                <td class="sticky left-0 z-10 bg-indigo-600 px-3 py-3">Net (income − expenses)</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ formatMoney(totals.net.budgeted) }}</td>
                                <td v-for="(v, i) in totals.net.actuals" :key="i" :class="['px-3 py-3 text-right tabular-nums', v < 0 && 'text-rose-200']">{{ formatCell(v) }}</td>
                                <td :class="['px-2 py-3 text-right tabular-nums', totals.net.total < 0 && 'text-rose-200']">{{ formatMoney(totals.net.total) }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ formatMoney(totals.net.remaining) }}</td>
                                <td v-if="canEdit" />
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </Card>

            <Card>
                <CardContent class="space-y-2 p-4 sm:p-5">
                    <label for="notes" class="text-sm font-medium text-foreground">Notes</label>
                    <Textarea v-if="canEdit" id="notes" v-model="notes" rows="3" maxlength="5000" placeholder="e.g. Rent increased from July; youth camp funded by special offering." />
                    <p v-else class="whitespace-pre-line text-sm text-muted-foreground">{{ budget.notes || 'No notes.' }}</p>
                </CardContent>
            </Card>

            <div v-if="canEdit && dirty" class="sticky bottom-4 z-20 flex items-center justify-between gap-3 rounded-xl border border-border bg-white p-3 pl-4 shadow-lg">
                <p class="text-sm font-medium text-foreground">
                    You have unsaved changes.
                    <span v-if="budget.status === 'approved'" class="block text-xs font-normal text-muted-foreground">Saving sends this budget back for review.</span>
                </p>
                <Button :disabled="saving" @click="save"><Loader2 v-if="saving" class="animate-spin" /><Save v-else /> Save</Button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
