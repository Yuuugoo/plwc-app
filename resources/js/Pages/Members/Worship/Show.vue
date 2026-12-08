<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import MembersLayout from '@/Layouts/MembersLayout.vue';
import WorshipFlow from '@/Components/Members/WorshipFlow.vue';
import MinistryList from '@/Components/Members/MinistryList.vue';
import { formatDay } from '@/lib/dates';

defineProps({ service: Object });
</script>

<template>
    <MembersLayout :title="`Worship flow · ${formatDay(service.service_date)}`" narrow>
        <Link :href="route('members.worship')" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-foreground">
            <ArrowLeft class="h-4 w-4" /> All services
        </Link>
        <h1 class="mt-4 text-3xl font-bold tracking-tight text-foreground">
            {{ formatDay(service.service_date, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) }}
        </h1>
        <p v-if="service.title || service.leader" class="mt-2 text-muted-foreground">
            <template v-if="service.title">{{ service.title }}</template>
            <template v-if="service.title && service.leader"> · </template>
            <template v-if="service.leader">Led by {{ service.leader }}</template>
        </p>

        <div class="mt-8 rounded-2xl border border-border bg-white p-3 sm:p-4">
            <WorshipFlow :items="service.items" class="p-2" />
        </div>
        <section v-if="service.ministries.length || service.ministry_blocks.length" class="mt-8">
            <h2 class="mb-3 text-xl font-bold text-foreground">Ministry announcement</h2>
            <div class="rounded-2xl border border-border bg-white p-4 sm:p-5">
                <MinistryList :ministries="service.ministries" :blocks="service.ministry_blocks" />
            </div>
        </section>
        <p v-if="service.notes" class="mt-4 whitespace-pre-line rounded-xl bg-white p-4 text-sm text-foreground/90 ring-1 ring-border">{{ service.notes }}</p>
    </MembersLayout>
</template>
