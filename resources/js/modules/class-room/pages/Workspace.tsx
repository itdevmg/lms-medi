import { Link } from '@inertiajs/react';
import { Activity, BookOpen, ChevronRight, CircleHelp, ClipboardList, ListChecks, NotebookPen, UserCheck } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { usePermission } from '@/core/hooks/use-permission';
import AppLayout from '@/core/layouts/authenticated-layout';

interface Props {
    class: { id: number; name: string; course_id: number; course: string; branch: string | null; period: string | null; instructors: string[] };
    counts: { participants: number; assignments: number; quizzes: number; to_grade: number; essays: number };
}

function Tile({ href, icon: Icon, title, detail, alert }: { href: string; icon: LucideIcon; title: string; detail: string; alert?: string }) {
    return (
        <Link href={href} className="flex min-h-20 items-center gap-3 rounded-lg border bg-card p-4 transition-colors hover:bg-accent/40">
            <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"><Icon className="size-5" /></span>
            <div className="min-w-0 flex-1">
                <p className="font-medium">{title}</p>
                <p className="text-xs text-muted-foreground">{detail}</p>
                {alert && <p className="mt-0.5 text-xs font-medium text-amber-700">{alert}</p>}
            </div>
            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
        </Link>
    );
}

/** Ruang kerja satu class: semua pekerjaan pengajar/admin untuk class ini di satu tempat. */
export default function Workspace({ class: cls, counts }: Props) {
    const { can } = usePermission();
    const id = cls.id;

    return (
        <AppLayout title={cls.name} breadcrumbs={[{ label: 'Kelas', href: can('class.view') ? '/admin/classes' : '/teaching/classes' }, { label: cls.name }]}>
            <div className="max-w-3xl space-y-4">
                <div className="space-y-1">
                    <h1 className="text-lg font-semibold tracking-tight">{cls.course}</h1>
                    <p className="text-sm text-muted-foreground">{cls.name}{cls.branch ? ` · ${cls.branch}` : ''}{cls.period ? ` · ${cls.period}` : ''}</p>
                    <p className="text-xs text-muted-foreground">Dosen: {cls.instructors.length > 0 ? cls.instructors.join(', ') : <span className="font-medium text-amber-700">belum ditetapkan</span>}</p>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    {can('enrollment.view') && <Tile href={`/admin/enrollments?class_id=${id}`} icon={UserCheck} title="Peserta" detail={`${counts.participants} peserta aktif`} />}
                    <Tile href={`/learning/courses/${cls.course_id}`} icon={BookOpen} title="Materi" detail="Struktur Week, materi inti dan lokal" />
                    {can('assignment.view') && <Tile href={`/admin/assignments?class_id=${id}`} icon={ClipboardList} title="Tugas" detail={`${counts.assignments} tugas terbit`} alert={counts.to_grade > 0 ? `${counts.to_grade} pengumpulan belum dinilai` : undefined} />}
                    {can('quiz.view') && <Tile href={`/admin/quizzes?class_id=${id}`} icon={ListChecks} title="Quiz" detail={`${counts.quizzes} quiz terbit`} alert={counts.essays > 0 ? `${counts.essays} attempt menunggu penilaian esai` : undefined} />}
                    {can('grading.view') && <Tile href={`/admin/gradebook/${id}`} icon={NotebookPen} title="Buku nilai" detail="Bobot, penerbitan, dan nilai akhir" />}
                    {can('progress.view') && <Tile href={`/admin/progress/${id}`} icon={Activity} title="Progres" detail="Penyelesaian per peserta" />}
                    {can('question.view') && <Tile href="/admin/questions" icon={CircleHelp} title="Bank soal" detail="Soal course ini dan lainnya" />}
                </div>
            </div>
        </AppLayout>
    );
}
