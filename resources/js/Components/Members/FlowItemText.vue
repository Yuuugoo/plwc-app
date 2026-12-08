<script setup>
import { songList, valueClass } from '@/Support/worship';

/** One line of the worship flow: "Praise / Song 1 ▶ Listen, Song 2 🎶 (note)". */
defineProps({ item: { type: Object, required: true } });
</script>

<template>
    <span>
        <span class="font-semibold text-foreground">{{ item.label }}</span>

        <!-- Songs, each with its own Listen button -->
        <template v-if="item.type === 'song' && songList(item).length">
            <span> / </span>
            <template v-for="(song, i) in songList(item)" :key="i">
                <span class="text-amber-600">{{ song.title }}</span>
                <a
                    v-if="song.link"
                    :href="song.link"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mx-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 align-middle text-xs font-semibold text-amber-800 transition hover:bg-amber-200"
                    :aria-label="`Listen to ${song.title}`"
                >▶ Listen</a>
                <span v-if="i < songList(item).length - 1">, </span>
            </template>
            <span aria-hidden="true"> 🎶</span>
        </template>

        <template v-else-if="item.value">
            <span> / </span>
            <component :is="item.link && !item.song ? 'a' : 'span'" :href="item.link && !item.song ? item.link : undefined" target="_blank" rel="noopener noreferrer" :class="valueClass[item.type]">{{ item.value }}</component>
        </template>

        <!-- Performance song -->
        <template v-if="item.song">
            <span> / </span>
            <span class="text-amber-600">{{ item.song }}</span>
            <a
                v-if="item.link"
                :href="item.link"
                target="_blank"
                rel="noopener noreferrer"
                class="mx-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 align-middle text-xs font-semibold text-amber-800 transition hover:bg-amber-200"
                :aria-label="`Listen to ${item.song}`"
            >▶ Listen</a>
            <span aria-hidden="true"> 🎶</span>
        </template>

        <span v-if="item.note" class="italic text-muted-foreground"> ({{ item.note }})</span>
    </span>
</template>
