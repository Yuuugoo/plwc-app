import { cva } from 'class-variance-authority';

export { default as Badge } from './Badge.vue';

export const badgeVariants = cva(
    'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold transition-colors',
    {
        variants: {
            variant: {
                default: 'bg-primary text-primary-foreground',
                secondary: 'bg-secondary text-secondary-foreground',
                outline: 'border border-border text-foreground',
                destructive: 'bg-red-100 text-red-700',
                success: 'bg-emerald-100 text-emerald-800',
                warning: 'bg-amber-100 text-amber-800',
                info: 'bg-accent text-accent-foreground',
            },
        },
        defaultVariants: { variant: 'default' },
    },
);
