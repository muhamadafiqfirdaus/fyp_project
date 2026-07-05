import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

export const statusBadgeVariants = cva(
    'inline-flex w-fit items-center justify-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap capitalize',
    {
        variants: {
            tone: {
                neutral: 'border-border bg-muted text-muted-foreground',
                info: 'border-transparent bg-info/10 text-info',
                success: 'border-transparent bg-success/10 text-success',
                warning: 'border-transparent bg-warning/10 text-warning',
                danger: 'border-transparent bg-destructive/10 text-destructive',
            },
        },
        defaultVariants: {
            tone: 'neutral',
        },
    },
);

export type StatusBadgeVariants = VariantProps<typeof statusBadgeVariants>;
export type Tone = NonNullable<StatusBadgeVariants['tone']>;

// Maps domain status/priority strings to a visual tone.
export function statusTone(value: string | null | undefined): Tone {
    switch ((value ?? '').toLowerCase()) {
        case 'approved':
        case 'active':
        case 'completed':
        case 'accepted':
        case 'low':
            return 'success';
        case 'pending':
        case 'expiring_soon':
        case 'medium':
            return 'warning';
        case 'rejected':
        case 'expired':
        case 'suspended':
        case 'closed':
        case 'high':
            return 'danger';
        case 'online':
        case 'offline':
            return 'info';
        default:
            return 'neutral';
    }
}
