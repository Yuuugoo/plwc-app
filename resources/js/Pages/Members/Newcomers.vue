<script setup>
import { HeartHandshake } from 'lucide-vue-next';
import MembersLayout from '@/Layouts/MembersLayout.vue';
import { Avatar } from '@/Components/ui/avatar';
import { Badge } from '@/Components/ui/badge';

defineProps({ newcomers: Array });
</script>

<template>
    <MembersLayout title="Newcomers">
        <h1 class="text-3xl font-bold tracking-tight text-foreground">Meet our newcomers</h1>
        <p class="mt-2 max-w-2xl text-muted-foreground">
            Say hello when you see them on Sunday! This page is only visible to signed-in members, so please don't share it outside the church.
        </p>

        <div v-if="newcomers.length" class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <article v-for="person in newcomers" :key="person.id" class="flex flex-col rounded-2xl border border-border bg-white p-5">
                <div class="flex items-center gap-4">
                    <Avatar :src="person.avatar_url" :name="person.name" class="h-16 w-16 text-lg" />
                    <div class="min-w-0">
                        <h2 class="truncate text-lg font-semibold text-foreground">{{ person.name }}</h2>
                        <Badge variant="info" class="mt-1">{{ person.grade_level }}</Badge>
                    </div>
                </div>
                <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-foreground/90">{{ person.introduction_content }}</p>
            </article>
        </div>
        <div v-else class="mt-8 rounded-xl border border-dashed border-border bg-white px-6 py-16 text-center">
            <HeartHandshake class="mx-auto h-8 w-8 text-muted-foreground" />
            <p class="mt-3 font-medium text-foreground">No newcomers to introduce right now</p>
        </div>
    </MembersLayout>
</template>
