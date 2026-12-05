import { Link } from '@inertiajs/react';
import { CalendarClock, ChevronRight } from 'lucide-react';
import AppLayout from '@/core/layouts/authenticated-layout';
import { formatDateTime } from '@/lib/format';
import { SubmissionStatusBadge } from '../../components/submission-status-badge';
import type { MyAssignment } from '../../types';

export default function Index({ assignments }: { assignments: MyAssignment[] }) {
    return (
        <AppLayout title="Tugas Saya" breadcrumbs={[{ label: 'Tugas Saya' }]}>
            <div className="mx-auto w-full max-w-2xl space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">Tugas Saya</h1>
                    <p className="text-sm text-muted-foreground">Tugas dari class yang Anda ikuti, diurutkan menurut tenggat.</p>
                </div>

                {assignments.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Belum ada tugas.</p>
                ) : (
                    <ul className="grid gap-3">
                        {assignments.map((a) => (
                            <li key={a.id}>
                                <Link href={`/my/assignments/${a.id}`} className="flex min-h-16 items-center gap-3 rounded-lg border bg-card p-4 transition-colors hover:bg-accent/40">
                                    <div className="min-w-0 flex-1 space-y-1">
                                        <p className="truncate font-medium">{a.title}</p>
                                        <p className="truncate text-xs text-muted-foreground">{a.course_title} · {a.class_name}</p>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <SubmissionStatusBadge status={a.status} />
                                            {a.due_at && (
                                                <span className={`flex items-center gap-1 text-xs ${a.is_past_due && a.status === 'not_submitted' ? 'text-destructive' : 'text-muted-foreground'}`}>
                                                    <CalendarClock className="size-3.5" />
                                                    {formatDateTime(a.due_at)}
                                                </span>
                                            )}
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
