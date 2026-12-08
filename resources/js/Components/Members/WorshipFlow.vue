<script setup>
import { computed } from 'vue';
import { letter, resolveItem, splitFlow } from '@/Support/worship';
import FlowItemText from '@/Components/Members/FlowItemText.vue';

/** The order of service in the church's printed format. */
const props = defineProps({
    items: { type: Array, required: true },
    /** Show at most this many lettered items (0 = all). */
    limit: { type: Number, default: 0 },
    /** Ministry announcement, for items that take their name from it. */
    ministries: { type: Array, default: () => [] },
});

const flow = computed(() => splitFlow(props.items.map((i) => resolveItem(i, props.ministries))));
const main = computed(() => (props.limit ? flow.value.main.slice(0, props.limit) : flow.value.main));
const hidden = computed(() => flow.value.main.length - main.value.length);
</script>

<template>
    <div class="space-y-4 text-[15px] leading-relaxed">
        <ul v-if="flow.before.length && !limit" class="space-y-1 rounded-xl bg-muted/60 px-4 py-3">
            <li v-for="(item, i) in flow.before" :key="`b${i}`" class="flex gap-2">
                <span aria-hidden="true">✌</span>
                <FlowItemText :item="item" />
            </li>
        </ul>

        <ol class="space-y-2">
            <li v-for="(item, i) in main" :key="`m${i}`" class="flex gap-3">
                <span class="w-6 shrink-0 text-right font-semibold text-primary">{{ letter(i) }}.</span>
                <FlowItemText :item="item" class="min-w-0" />
            </li>
        </ol>
        <p v-if="hidden > 0" class="pl-9 text-sm text-muted-foreground">+ {{ hidden }} more</p>
    </div>
</template>
