<script setup>
import { Label } from '@/Components/ui/label';

defineProps({
    label: { type: String, required: true },
    for: { type: String, default: undefined },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    optional: { type: Boolean, default: false },
});
</script>

<template>
    <div class="space-y-2">
        <Label :for="$props.for">
            {{ label }}
            <span v-if="optional" class="font-normal text-muted-foreground">(optional)</span>
        </Label>
        <slot />
        <p v-if="error" class="text-sm font-medium text-destructive">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
    </div>
</template>
