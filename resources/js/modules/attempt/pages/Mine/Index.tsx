import { Link } from '@inertiajs/react';
import { CalendarClock, ChevronRight, Timer } from 'lucide-react';
import AppLayout from '@/core/layouts/authenticated-layout';
import { formatDateTime } from '@/lib/format';
import type { MyQuiz } from '../../types';

const STATE: Record<MyQuiz['state'], { label: string; className: string }> = {
    open: { label: 'Dibuka', className: 'bg-emerald-50 text-emerald-700' },
    upcoming: { label: 'Belum dibuka', className: 'bg-amber-50 text-amber-700' },
    closed: { label: 'Ditutup', className: 'bg-muted text-muted-foreground' },
};

export default function Index({ quizzes }: { quizzes: MyQuiz[] }) {
    return (
        <AppLayout title="Quiz Saya" breadcrumbs={[{ label: 'Quiz Saya' }]}>
            <div className="mx-auto w-full max-w-2xl space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">Quiz Saya</h1>
                    <p className="text-sm text-muted-foreground">Quiz dari class yang Anda ikuti.</p>
                </div>

                {quizzes.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Belum ada quiz.</p>
                ) : (
                    <ul className="grid gap-3">
                        {quizzes.map((q) => (
                            <li key={q.id}>
                                <Link href={`/my/quizzes/${q.id}`} className="flex min-h-16 items-center gap-3 rounded-lg border bg-card p-4 transition-colors hover:bg-accent/40">
                                    <div className="min-w-0 flex-1 space-y-1">
                                        <p className="truncate font-medium">{q.title}</p>
                                        <p className="truncate text-xs text-muted-foreground">{q.course_title} · {q.class_name}</p>
                                        <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                            <span className={`rounded-md px-1.5 py-0.5 text-[11px] font-medium ${STATE[q.state].className}`}>{STATE[q.state].label}</span>
                                            {q.in_progress && <span className="rounded-md bg-blue-50 px-1.5 py-0.5 text-[11px] font-medium text-blue-700">Sedang dikerjakan</span>}
                                            {q.time_limit_min && <span className="flex items-center gap-1"><Timer className="size-3.5" />{q.time_limit_min} menit</span>}
                                            <span>Attempt {q.attempts_used}/{q.max_attempts}</span>
                                            {q.available_until && <span className="flex items-center gap-1"><CalendarClock className="size-3.5" />s/d {formatDateTime(q.available_until)}</span>}
                                        </div>
                                    </div>
                                    <ChevronRight className="size-5 shrink-0 text-muted-foreground" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
