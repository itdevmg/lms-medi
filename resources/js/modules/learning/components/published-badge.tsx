import { cn } from 'cn';

/** Satu-satunya pemetaan tampilan status terbit/draf konten. */
export function PublishedBadge({ published }: { published: boolean }) {
    return (
        <span className={cn('rounded-md px-1.5 py-0.5 text-[11px] font-medium', published ? 'bg-emerald-50 text-emerald-700' : 'bg-muted text-muted-foreground')}>
            {published ? 'Terbit' : 'Draf'}
        </span>
    );
}
