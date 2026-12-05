import { Link } from '@inertiajs/react';
import { BookOpen, CheckCircle2, ClipboardCheck, ListChecks, Trophy } from 'lucide-react';
import AppLayout from '@/core/layouts/authenticated-layout';
import { formatDateTime } from '@/lib/format';
import { ProgressBar } from '@/modules/learner/components/progress-bar';

interface Course { class_id: number; course_title: string; class_name: string; status_label: string; progress: { done: number; total: number; percent: number } }
interface HistoryItem { event: string; subject: string | null; course_title: string; at: string }

/** Tampilan riwayat per jenis kejadian (satu tempat; backend hanya mengirim kunci kejadian). */
const EVENTS: Record<string, { label: string; icon: typeof BookOpen }> = {
    material_completed: { label: 'Menyelesaikan materi', icon: CheckCircle2 },
    quiz_submitted: { label: 'Mengumpulkan quiz', icon: ListChecks },
    assignment_submitted: { label: 'Mengumpulkan tugas', icon: ClipboardCheck },
    course_completed: { label: 'Menyelesaikan course', icon: Trophy },
};

export default function Index({ courses, history }: { courses: Course[]; history: HistoryItem[] }) {
    return (
        <AppLayout title="Progress Saya" breadcrumbs={[{ label: 'Progress Saya' }]}>
            <div className="mx-auto w-full max-w-2xl space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">Progress Saya</h1>
                    <p className="text-sm text-muted-foreground">Penyelesaian materi dan quiz per course, serta aktivitas terbaru Anda.</p>
                </div>

                {courses.length === 0 && <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Belum ada course yang dapat dibuka.</p>}
                {courses.map((c) => (
                    <Link key={c.class_id} href={`/my/classes/${c.class_id}`} className="block space-y-2 rounded-lg border bg-card p-4 hover:bg-accent/40">
                        <div className="flex items-center justify-between gap-3">
                            <div className="min-w-0"><p className="truncate font-medium">{c.course_title}</p><p className="text-xs text-muted-foreground">{c.class_name}</p></div>
                            <span className="shrink-0 text-xs text-muted-foreground">{c.status_label}</span>
                        </div>
                        <ProgressBar percent={c.progress.percent} label={`${c.progress.done} dari ${c.progress.total} selesai (${c.progress.percent}%)`} />
                    </Link>
                ))}

                {history.length > 0 && (
                    <section className="space-y-2">
                        <h2 className="font-medium">Aktivitas terbaru</h2>
                        <ul className="divide-y rounded-lg border bg-card">
                            {history.map((h, i) => {
                                const meta = EVENTS[h.event] ?? { label: h.event, icon: BookOpen };

                                return (
                                    <li key={i} className="flex items-start gap-3 px-4 py-3 text-sm">
                                        <meta.icon className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                        <div className="min-w-0 flex-1">
                                            <p>{meta.label}{h.subject ? `: ${h.subject}` : ''}</p>
                                            <p className="text-xs text-muted-foreground">{h.course_title} · {formatDateTime(h.at)}</p>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
