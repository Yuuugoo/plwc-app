<script setup>
/** Who serves where this Sunday, plus extra sections such as Performances or Cleaners. */
defineProps({
    ministries: { type: Array, default: () => [] },
    blocks: { type: Array, default: () => [] },
});
</script>

<template>
    <div class="space-y-5">
        <dl v-if="ministries.length" class="divide-y divide-border">
            <div v-for="(m, i) in ministries" :key="i" class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-4 py-2 text-[15px]">
                <dt class="text-muted-foreground">{{ m.role }}</dt>
                <dd class="font-medium text-foreground">{{ m.people || '—' }}</dd>
            </div>
        </dl>
        <section v-for="(b, i) in blocks" :key="`b${i}`" class="rounded-xl bg-muted/60 px-4 py-3">
            <h3 class="text-sm font-semibold uppercase tracking-wider text-primary">{{ b.title }}</h3>
            <p v-if="b.body" class="mt-1 whitespace-pre-line text-foreground">{{ b.body }}</p>
            <p v-if="b.note" class="mt-1 text-sm text-muted-foreground">{{ b.note }}</p>
        </section>
    </div>
</template>
