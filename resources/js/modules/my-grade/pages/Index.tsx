import { ProgressBar } from '@/modules/learner/components/progress-bar';
import AppLayout from '@/core/layouts/authenticated-layout';

interface GradeRow { name: string; weight: number; max_score: number; score: number | null; feedback: string | null }
interface ClassGrades { class_id: number; course_title: string; class_name: string; items: GradeRow[]; final: number | null }

export default function Index({ classes }: { classes: ClassGrades[] }) {
    return (
        <AppLayout title="Nilai Saya" breadcrumbs={[{ label: 'Nilai Saya' }]}>
            <div className="mx-auto w-full max-w-2xl space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">Nilai Saya</h1>
                    <p className="text-sm text-muted-foreground">Hanya komponen yang sudah diterbitkan pengajar. Nilai akhir bersifat sementara sampai semua komponen terbit.</p>
                </div>
                {classes.length === 0 && <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Belum ada nilai.</p>}
                {classes.map((c) => (
                    <section key={c.class_id} className="space-y-3 rounded-lg border bg-card p-4">
                        <div>
                            <h2 className="font-medium">{c.course_title}</h2>
                            <p className="text-xs text-muted-foreground">{c.class_name}</p>
                        </div>
                        {c.final !== null && <ProgressBar percent={c.final} label={`Nilai akhir sementara ${c.final}`} />}
                        {c.items.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Belum ada komponen yang diterbitkan.</p>
                        ) : (
                            <ul className="divide-y text-sm">
                                {c.items.map((i) => (
                                    <li key={i.name} className="space-y-1 py-2">
                                        <div className="flex items-center justify-between gap-3">
                                            <span className="font-medium">{i.name}</span>
                                            <span className="tabular-nums">{i.score ?? '–'} / {i.max_score}</span>
                                        </div>
                                        <p className="text-xs text-muted-foreground">Bobot {i.weight}%</p>
                                        {i.feedback && <p className="whitespace-pre-wrap rounded-md bg-muted/60 p-2 text-xs">{i.feedback}</p>}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                ))}
            </div>
        </AppLayout>
    );
}
