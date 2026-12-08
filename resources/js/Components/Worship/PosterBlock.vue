<script setup>
import { computed } from 'vue';

/**
 * One line of a poster (an item of the flow, a ministry row, an extra section…).
 * Sizes are in poster pixels (posters are 1080 px wide) times `scale`.
 * Spacing is inside each block, so heights simply add up when splitting pages.
 */
const props = defineProps({
    block: { type: Object, required: true },
    scale: { type: Number, default: 1 },
    theme: { type: Object, required: true },
});

const px = (n) => `${Math.round(n * props.scale)}px`;
const b = computed(() => props.block);
const valueColor = computed(() => ({
    song: props.theme.song,
    scripture: props.theme.scripture,
    text: props.theme.text,
}[b.value.item?.type] ?? props.theme.text));
</script>

<template>
    <!-- Worship flow: before-service line, or lettered item -->
    <div
        v-if="b.kind === 'before' || b.kind === 'main'"
        :style="{ display: 'flex', gap: px(18), paddingBottom: px(b.kind === 'main' ? 22 : 10), fontSize: px(29), lineHeight: 1.35, color: theme.text }"
    >
        <span v-if="b.kind === 'main'" :style="{ width: px(44), flexShrink: 0, textAlign: 'right', fontWeight: 700, color: theme.letter }">{{ b.letter }}.</span>
        <span v-else :style="{ width: px(30), flexShrink: 0 }">✌</span>
        <span style="min-width: 0">
            <span :style="{ fontWeight: 700 }">{{ b.item.label }}</span>
            <template v-if="b.item.value">
                <span> / </span>
                <span :style="{ color: valueColor, fontWeight: 600, textDecoration: b.item.type === 'scripture' ? 'underline' : 'none', textUnderlineOffset: px(5) }">{{ b.item.value }}</span>
                <span v-if="b.item.type === 'song'"> 🎶</span>
            </template>
            <template v-if="b.item.song">
                <span> / </span>
                <span :style="{ color: theme.song, fontWeight: 600 }">{{ b.item.song }}</span>
                <span> 🎶</span>
            </template>
            <span v-if="b.item.note" :style="{ fontStyle: 'italic', opacity: 0.8 }"> ({{ b.item.note }})</span>
        </span>
    </div>

    <!-- Space between the before-list and the lettered list -->
    <div v-else-if="b.kind === 'gap'" :style="{ height: px(24) }" />

    <!-- Ministry row: role on the left (right-aligned), people on the right -->
    <div
        v-else-if="b.kind === 'ministry'"
        :style="{ display: 'grid', gridTemplateColumns: '1fr 1.15fr', alignItems: 'center', columnGap: px(36), paddingBottom: px(24), fontSize: px(30), lineHeight: 1.3, color: theme.text }"
    >
        <span :style="{ textAlign: 'right', fontWeight: 600 }">{{ b.row.role }}:</span>
        <span :style="{ fontWeight: 500 }">{{ b.row.people || '—' }}</span>
    </div>

    <!-- Extra section (Performances, Cleaners…) -->
    <div v-else-if="b.kind === 'block'" :style="{ textAlign: 'center', padding: `${px(18)} 0 ${px(26)}`, color: theme.text }">
        <p :style="{ fontFamily: '\'Playfair Display\', Georgia, serif', fontStyle: 'italic', fontWeight: 900, fontSize: px(64), lineHeight: 1.1, color: theme.accent, margin: 0 }">{{ b.block.title }}</p>
        <p v-if="b.block.body" :style="{ fontSize: px(31), fontWeight: 500, margin: `${px(14)} 0 0`, lineHeight: 1.35 }">{{ b.block.body }}</p>
        <p v-if="b.block.note" :style="{ fontSize: px(22), margin: `${px(14)} 0 0`, opacity: 0.8 }">{{ b.block.note }}</p>
    </div>
</template>
