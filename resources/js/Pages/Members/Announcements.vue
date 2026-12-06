<script setup>
import { Megaphone } from 'lucide-vue-next';
import MembersLayout from '@/Layouts/MembersLayout.vue';
import AnnouncementCard from '@/Components/Members/AnnouncementCard.vue';
import Pagination from '@/Components/Admin/Pagination.vue';

defineProps({ announcements: Object });
</script>

<template>
    <MembersLayout title="Announcements" narrow>
        <h1 class="text-3xl font-bold tracking-tight text-foreground">Announcements</h1>
        <p class="mt-2 text-muted-foreground">News and reminders from church leaders.</p>

        <div v-if="announcements.data.length" class="mt-8 space-y-4">
            <AnnouncementCard v-for="item in announcements.data" :key="item.id" :announcement="item" />
        </div>
        <div v-else class="mt-8 rounded-xl border border-dashed border-border bg-white px-6 py-16 text-center">
            <Megaphone class="mx-auto h-8 w-8 text-muted-foreground" />
            <p class="mt-3 font-medium text-foreground">No announcements right now</p>
            <p class="mt-1 text-sm text-muted-foreground">New announcements will show up here.</p>
        </div>

        <Pagination :paginator="announcements" class="mt-8" />
    </MembersLayout>
</template>
