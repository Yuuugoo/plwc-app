import { clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

/** Merge Tailwind classes, letting later classes override earlier ones. */
export function cn(...inputs) {
    return twMerge(clsx(inputs));
}
