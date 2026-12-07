<script setup>
import { computed, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ChevronRight, Loader2, Plus, Wallet } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ApprovalBadge from '@/Components/Admin/ApprovalBadge.vue';
import FormField from '@/Components/Admin/FormField.vue';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { formatMoney } from '@/Support/budget';

const props = defineProps({ years: Array, suggestedYear: Number });

const canEdit = computed(() => !!usePage().props.auth.can['edit budget']);
const emptyText = computed(() => canEdit.value
    ? 'Start a sheet for the year. It comes with common church lines you can rename or remove.'
    : "The treasurer hasn't started a budget yet. When they save one, it appears here for you to review and approve. You'll see a count in the menu when something is waiting.");

const open = ref(false);
const form = useForm({ year: props.suggestedYear, copy_from: props.years[0]?.year ?? '' });
const create = () => form.post(route('admin.budget.store'), { onSuccess: () => (open.value = false) });

const net = (y) => y.totals.income.actual - y.totals.expense.actual;
</script>

<template>
    <AuthenticatedLayout title="Budget" description="Yearly budget vs actual, encoded by the treasurer and approved by the president or vice president.">
        <template v-if="canEdit" #actions>
            <Button @click="open = true"><Plus /> New budget year</Button>
        </template>

        <div v-if="years.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <Link
                v-for="y in years"
                :key="y.year"
                :href="route('admin.budget.show', y.year)"
                class="group rounded-xl border border-border bg-card p-5 shadow-sm transition hover:border-primary/40 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="text-2xl font-bold text-foreground">{{ y.year }}</span>
                    <ApprovalBadge :status="y.status" />
                </div>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted-foreground">Income</dt>
                        <dd class="text-right tabular-nums">
                            <span class="font-semibold text-foreground">{{ formatMoney(y.totals.income.actual) }}</span>
                            <span class="text-muted-foreground"> / {{ formatMoney(y.totals.income.budgeted) }}</span>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted-foreground">Expenses</dt>
                        <dd class="text-right tabular-nums">
                            <span class="font-semibold text-foreground">{{ formatMoney(y.totals.expense.actual) }}</span>
                            <span class="text-muted-foreground"> / {{ formatMoney(y.totals.expense.budgeted) }}</span>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-border pt-2">
                        <dt class="font-medium text-foreground">Net so far</dt>
                        <dd :class="['font-semibold tabular-nums', net(y) < 0 ? 'text-red-600' : 'text-emerald-700']">₱ {{ formatMoney(net(y)) }}</dd>
                    </div>
                </dl>
                <p class="mt-4 flex items-center text-sm font-medium text-primary">
                    Open sheet <ChevronRight class="h-4 w-4 transition group-hover:translate-x-0.5" />
                </p>
            </Link>
        </div>
        <Card v-else class="flex flex-col items-center px-6 py-16 text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent text-primary"><Wallet class="h-6 w-6" /></span>
            <p class="mt-4 font-semibold text-foreground">No budget sheets yet</p>
            <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                {{ emptyText }}
            </p>
            <Button v-if="canEdit" class="mt-5" @click="open = true"><Plus /> New budget year</Button>
        </Card>

        <Dialog v-model:open="open">
            <DialogContent>
                <div>
                    <DialogTitle>New budget year</DialogTitle>
                    <DialogDescription class="mt-1">Monthly amounts start empty. Copying a year brings over its lines and budget amounts.</DialogDescription>
                </div>
                <form class="space-y-5" @submit.prevent="create">
                    <FormField label="Year" for="year" :error="form.errors.year">
                        <Input id="year" v-model="form.year" type="number" min="2000" max="2100" required />
                    </FormField>
                    <FormField label="Start from" for="copy_from" :error="form.errors.copy_from">
                        <NativeSelect id="copy_from" v-model="form.copy_from">
                            <option value="">Standard church lines</option>
                            <option v-for="y in years" :key="y.year" :value="y.year">Copy lines from {{ y.year }}</option>
                        </NativeSelect>
                    </FormField>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" @click="open = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing"><Loader2 v-if="form.processing" class="animate-spin" /> Create sheet</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </AuthenticatedLayout>
</template>
