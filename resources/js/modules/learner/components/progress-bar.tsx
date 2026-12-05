/** Bilah progres; persen dihitung backend (CoursePlayerService), di sini hanya ditampilkan. */
export function ProgressBar({ percent, label }: { percent: number; label?: string }) {
    return (
        <div className="space-y-1">
            <div className="h-2 w-full overflow-hidden rounded-full bg-muted" role="progressbar" aria-valuenow={percent} aria-valuemin={0} aria-valuemax={100} aria-label={label ?? 'Progres'}>
                <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${percent}%` }} />
            </div>
            {label && <p className="text-xs text-muted-foreground">{label}</p>}
        </div>
    );
}
