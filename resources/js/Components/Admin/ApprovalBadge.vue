<script setup>
import { CircleCheck, Clock } from 'lucide-vue-next';
import { Badge } from '@/Components/ui/badge';

defineProps({ status: { type: String, required: true } });
</script>

<template>
    <Badge v-if="status === 'approved'" variant="success"><CircleCheck class="h-3 w-3" /> Approved</Badge>
    <Badge v-else variant="warning"><Clock class="h-3 w-3" /> Needs review</Badge>
</template>
