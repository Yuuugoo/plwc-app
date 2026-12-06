<script setup>
import {
    AlertDialogContent, AlertDialogDescription, AlertDialogOverlay,
    AlertDialogPortal, AlertDialogRoot, AlertDialogTitle,
} from 'reka-ui';
import { buttonVariants } from '@/Components/ui/button';
import { confirmState, settleConfirm } from './useConfirm';

// Mounted once in the admin layout; opened via `await confirm({...})`.
// Plain buttons settle the result themselves: reka's Action/Cancel close the
// dialog first, which would resolve the promise as "cancelled".
</script>

<template>
    <AlertDialogRoot :open="confirmState.open" @update:open="(open) => !open && settleConfirm(false)">
        <AlertDialogPortal>
            <AlertDialogOverlay class="fixed inset-0 z-50 bg-slate-950/50 data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0" />
            <AlertDialogContent class="fixed left-1/2 top-1/2 z-50 grid w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 gap-4 rounded-xl border border-border bg-background p-6 shadow-xl data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95">
                <div class="space-y-2">
                    <AlertDialogTitle class="text-lg font-semibold text-foreground">{{ confirmState.title }}</AlertDialogTitle>
                    <AlertDialogDescription class="text-sm text-muted-foreground">{{ confirmState.description }}</AlertDialogDescription>
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" :class="buttonVariants({ variant: 'outline' })" @click="settleConfirm(false)">{{ confirmState.cancelText }}</button>
                    <button
                        type="button"
                        :class="buttonVariants({ variant: confirmState.destructive ? 'destructive' : 'default' })"
                        @click="settleConfirm(true)"
                    >{{ confirmState.confirmText }}</button>
                </div>
            </AlertDialogContent>
        </AlertDialogPortal>
    </AlertDialogRoot>
</template>
