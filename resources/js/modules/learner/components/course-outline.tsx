import { Link } from '@inertiajs/react';
import { CheckCircle2, Circle, ClipboardList, ListChecks, Lock, PlayCircle } from 'lucide-react';
import { cn } from 'cn';
import type { PlayerItem, PlayerWeek } from '../types';

function StatusIcon({ item, current }: { item: PlayerItem; current: boolean }) {
    if (item.locked) return <Lock className="size-5 shrink-0 text-muted-foreground/60" aria-label="Terkunci" />;
    if (item.done) return <CheckCircle2 className="size-5 shrink-0 text-emerald-600" aria-label="Selesai" />;
    if (current) return <PlayCircle className="size-5 shrink-0 text-primary" aria-label="Sedang dibuka" />;

    return <Circle className="size-5 shrink-0 text-muted-foreground/50" aria-label="Belum" />;
}

/** Daftar isi per week: materi lalu quiz penutup, dengan penanda selesai. Week yang sedang dibuka terbuka otomatis. */
export function CourseOutline({ classId, weeks, currentKey, onNavigate }: { classId: number; weeks: PlayerWeek[]; currentKey: string | null; onNavigate?: () => void }) {
    return (
        <nav aria-label="Daftar materi" className="space-y-3">
            {weeks.map((week) => (
                <details key={week.id} open={week.items.some((i) => i.key === currentKey) || week.done < week.total} className="group rounded-lg border bg-card">
                    <summary className="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2">
                        <div className="min-w-0">
                            <p className="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">{week.number ? `Week ${week.number}` : 'Tambahan'}</p>
                            <p className="truncate text-sm font-semibold">{week.title}</p>
                        </div>
                        <span className="shrink-0 text-xs text-muted-foreground">{week.done}/{week.total}</span>
                    </summary>
                    <ul className="border-t">
                        {week.items.map((item) => {
                            const current = item.key === currentKey;

                            if (item.locked) {
                                return (
                                    <li key={item.key} title={item.lock_reason ?? undefined} aria-disabled="true">
                                        <div className="flex min-h-12 cursor-not-allowed items-center gap-3 px-4 py-2 text-sm text-muted-foreground">
                                            <StatusIcon item={item} current={false} />
                                            <span className="min-w-0 flex-1">
                                                <span className="line-clamp-2">{item.title}</span>
                                                <span className="block text-xs">{item.lock_reason}</span>
                                            </span>
                                        </div>
                                    </li>
                                );
                            }

                            return (
                                <li key={item.key}>
                                    <Link
                                        href={`/my/classes/${classId}?item=${item.key}`}
                                        onClick={onNavigate}
                                        className={cn('flex min-h-12 items-center gap-3 px-4 py-2 text-sm transition-colors hover:bg-accent/40', current && 'bg-primary/10 font-medium')}
                                        aria-current={current ? 'page' : undefined}
                                    >
                                        <StatusIcon item={item} current={current} />
                                        <span className="min-w-0 flex-1">
                                            <span className="line-clamp-2">{item.title}</span>
                                            <span className="text-xs text-muted-foreground">{item.group ?? ''}</span>
                                        </span>
                                        {item.kind === 'quiz' ? <ListChecks className="size-4 shrink-0 text-primary" /> : item.kind === 'assignment' ? <ClipboardList className="size-4 shrink-0 text-primary" /> : <span className="shrink-0 text-[11px] text-muted-foreground">{item.type_label}</span>}
                                    </Link>
                                </li>
                            );
                        })}
                    </ul>
                </details>
            ))}
        </nav>
    );
}
