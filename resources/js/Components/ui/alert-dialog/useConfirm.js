import { reactive } from 'vue';

export const confirmState = reactive({
    open: false,
    title: '',
    description: '',
    confirmText: 'Confirm',
    cancelText: 'Cancel',
    destructive: false,
});

let resolver = null;

/**
 * Accessible replacement for window.confirm().
 * Usage: if (await confirm({ title: 'Delete?', destructive: true })) { ... }
 */
export function confirm(options = {}) {
    settleConfirm(false);
    Object.assign(confirmState, {
        title: 'Are you sure?',
        description: '',
        confirmText: 'Confirm',
        cancelText: 'Cancel',
        destructive: false,
        ...options,
        open: true,
    });
    return new Promise((resolve) => (resolver = resolve));
}

export function settleConfirm(value) {
    confirmState.open = false;
    if (resolver) {
        const resolve = resolver;
        resolver = null;
        resolve(value);
    }
}
