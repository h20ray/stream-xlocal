import type { NewsPostStatus } from './types';

/**
 * Badge tint per post status, shared by the post list, the editor and the
 * newsroom dashboard. Used with `<Badge variant="outline">`.
 */
const STATUS_CLASSES: Record<NewsPostStatus, string> = {
    draft: 'border-border bg-muted text-muted-foreground',
    pending:
        'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    scheduled: 'border-sky-500/30 bg-sky-500/10 text-sky-700 dark:text-sky-300',
    published:
        'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    trash: 'border-destructive/30 bg-destructive/10 text-destructive',
};

export function postStatusClass(status: NewsPostStatus): string {
    return STATUS_CLASSES[status];
}
