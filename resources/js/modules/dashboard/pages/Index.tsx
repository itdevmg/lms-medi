import { Link } from '@inertiajs/react';
import { BookOpen, CalendarClock, ChevronRight, ClipboardList, ListChecks } from 'lucide-react';
import AppLayout from '@/core/layouts/authenticated-layout';
import { formatDateTime } from '@/lib/format';
import { ProgressBar } from '@/modules/learner/components/progress-bar';

interface Props {
    learner: {
        continue: { class_id: number; course_title: string; class_name: string; progress: { done: number; total: number; percent: number; status: string } }[];
        deadlines: { kind: 'assignment' | 'quiz'; id: number; title: string; course_title: string; due_at: string; overdue: boolean; href: string }[];
    } | null;
    inbox: { totals: { to_grade: number; essays: number }; classes: { class_id: number; label: string; to_grade: number; essays: number }[] } | null;
    system: { users: number; courses: number; classes: number; enrollments: number } | null;
}

const SYSTEM_LABELS: Record<string, string> = { users: 'Pengguna', courses: 'Course', classes: 'Kelas', enrollments: 'Peserta aktif' };

function Section({ title, children, action }: { title: string; children: React.ReactNode; action?: React.ReactNode }) {
    return (
        <section className="space-y-3">
            <div className="flex items-center justify-between gap-3">
                <h2 className="font-semibold">{title}</h2>
                {action}
            </div>
            {children}
        </section>
    );
}

export default function Index({ learner, inbox, system }: Props) {
    return (
        <AppLayout title="Beranda" breadcrumbs={[{ label: 'Beranda' }]}>
            <div className="mx-auto w-full max-w-3xl space-y-8">
                {learner && (
                    <>
                        <Section title="Lanjutkan belajar">
                            {learner.continue.length === 0 ? (
                                <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Belum ada course yang dapat dibuka. Matkul semester berikutnya terbuka otomatis saat tahun akademiknya dimulai.</p>
                            ) : (
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {learner.continue.map((c) => (
                                        <Link key={c.class_id} href={`/my/classes/${c.class_id}`} className="block space-y-2 rounded-lg border bg-card p-4 transition-colors hover:bg-accent/40">
                                            <div className="flex items-center gap-3">
                                                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><BookOpen className="size-5" /></span>
                                                <div className="min-w-0"><p className="truncate font-medium">{c.course_title}</p><p className="truncate text-xs text-muted-foreground">{c.class_name}</p></div>
                                            </div>
                                            <ProgressBar percent={c.progress.percent} label={c.progress.status === 'completed' ? 'Selesai' : `${c.progress.done} dari ${c.progress.total} selesai (${c.progress.percent}%)`} />
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </Section>

                        <Section title="Tenggat terdekat" action={<Link href="/my/assignments" className="text-sm text-primary">Semua tugas</Link>}>
                            {learner.deadlines.length === 0 ? (
                                <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Tidak ada tugas atau quiz yang menunggu. 🎉</p>
                            ) : (
                                <ul className="divide-y rounded-lg border bg-card">
                                    {learner.deadlines.map((d) => (
                                        <li key={`${d.kind}-${d.id}`}>
                                            <Link href={d.href} className="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-accent/40">
                                                {d.kind === 'quiz' ? <ListChecks className="size-5 shrink-0 text-primary" /> : <ClipboardList className="size-5 shrink-0 text-primary" />}
                                                <div className="min-w-0 flex-1">
                                                    <p className="truncate text-sm font-medium">{d.title}</p>
                                                    <p className="truncate text-xs text-muted-foreground">{d.course_title}</p>
                                                </div>
                                                <span className={`flex shrink-0 items-center gap-1 text-xs ${d.overdue ? 'text-destructive' : 'text-muted-foreground'}`}><CalendarClock className="size-3.5" />{formatDateTime(d.due_at)}</span>
                                                <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            <div className="flex flex-wrap gap-3 text-sm"><Link href="/my/quizzes" className="text-primary">Semua quiz</Link><Link href="/my/progress" className="text-primary">Progres saya</Link></div>
                        </Section>
                    </>
                )}

                {inbox && (
                    <Section title="Perlu tindakan">
                        <div className="grid grid-cols-2 gap-3">
                            {[['Tugas belum dinilai', inbox.totals.to_grade], ['Esai belum dinilai', inbox.totals.essays]].map(([label, value]) => (
                                <div key={label} className="rounded-lg border bg-card p-4"><p className="text-xs text-muted-foreground">{label}</p><p className="text-2xl font-semibold">{value}</p></div>
                            ))}
                        </div>
                        {inbox.classes.length === 0 ? (
                            <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Semua beres. Tidak ada yang menunggu tindakan Anda.</p>
                        ) : (
                            <ul className="divide-y rounded-lg border bg-card">
                                {inbox.classes.map((c) => (
                                    <li key={c.class_id}>
                                        <Link href={`/admin/classes/${c.class_id}/workspace`} className="flex min-h-14 flex-wrap items-center gap-x-3 gap-y-1 px-4 py-2 hover:bg-accent/40">
                                            <span className="min-w-0 flex-1 truncate text-sm font-medium">{c.label}</span>
                                            {c.to_grade > 0 && <span className="rounded-md bg-blue-50 px-1.5 py-0.5 text-[11px] font-medium text-blue-700">{c.to_grade} tugas</span>}
                                            {c.essays > 0 && <span className="rounded-md bg-violet-50 px-1.5 py-0.5 text-[11px] font-medium text-violet-700">{c.essays} esai</span>}
                                            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>
                )}

                {system && (
                    <Section title="Ringkasan sistem">
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {Object.entries(system).map(([key, value]) => (
                                <div key={key} className="rounded-lg border bg-card p-4"><p className="text-xs text-muted-foreground">{SYSTEM_LABELS[key]}</p><p className="text-2xl font-semibold">{value}</p></div>
                            ))}
                        </div>
                    </Section>
                )}

                {!learner && !inbox && !system && <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">Selamat datang. Gunakan menu untuk mulai.</p>}
            </div>
        </AppLayout>
    );
}
