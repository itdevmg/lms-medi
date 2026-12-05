import { cn } from 'cn';

/** Penanda status aktif/nonaktif; satu-satunya tempat pemetaan tampilannya. */
export function ActiveBadge({ active }: { active: boolean }) {
    return (
        <span
            className={cn(
                'rounded-md px-1.5 py-0.5 text-[11px] font-medium',
                active ? 'bg-emerald-50 text-emerald-700' : 'bg-muted text-muted-foreground',
            )}
        >
            {active ? 'Aktif' : 'Nonaktif'}
        </span>
    );
}
