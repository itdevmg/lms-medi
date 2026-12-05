import { Link, useForm } from '@inertiajs/react';
import { CheckCircle2, XCircle } from 'lucide-react';
import type { FormEventHandler } from 'react';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Textarea } from '@/core/components/ui/textarea';
import { usePermission } from '@/core/hooks/use-permission';
import AppLayout from '@/core/layouts/authenticated-layout';

interface Item { question_id: number; type: string; type_label: string; body: string; max_points: number; answer: string; key: string[]; is_correct: boolean | null; points: number | null; feedback: string }
interface Attempt { id: number; quiz_id: number; quiz_title: string; student: { name: string; email: string }; attempt_no: number; status_label: string; timed_out: boolean; score: number | null; max_score: number | null; items: Item[] }

export default function Show({ attempt }: { attempt: Attempt }) {
    const { can } = usePermission();
    const essays = attempt.items.filter((i) => i.type === 'essay');
    const form = useForm<{ grades: Record<number, { points: string; feedback: string }> }>({
        grades: Object.fromEntries(essays.map((i) => [i.question_id, { points: i.points === null ? '' : String(i.points), feedback: i.feedback }])),
    });
    const save: FormEventHandler = (e) => {
        e.preventDefault();
        form.transform((d) => ({ grades: Object.fromEntries(Object.entries(d.grades).filter(([, g]) => g.points !== '')) }));
        form.put(`/admin/attempts/${attempt.id}/essays`, { preserveScroll: true });
    };

    return (
        <AppLayout title="Periksa attempt" breadcrumbs={[{ label: 'Quizzes' }, { label: attempt.quiz_title, href: `/admin/quizzes/${attempt.quiz_id}/attempts` }, { label: attempt.student.name }]}>
            <div className="max-w-3xl space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">{attempt.quiz_title}</h1>
                    <p className="text-sm text-muted-foreground">{attempt.student.name} ({attempt.student.email}) · attempt {attempt.attempt_no} · {attempt.status_label}{attempt.timed_out ? ' · waktu habis' : ''}</p>
                    {attempt.score !== null && <p className="mt-1 text-sm">Skor: <strong>{attempt.score} / {attempt.max_score}</strong></p>}
                </div>

                <form onSubmit={save} className="space-y-3">
                    {attempt.items.map((item, index) => (
                        <section key={item.question_id} className="space-y-2 rounded-lg border bg-card p-4 text-sm">
                            <div className="flex items-start justify-between gap-3">
                                <p className="font-medium">{index + 1}. {item.body}</p>
                                <span className="shrink-0 text-xs text-muted-foreground">{item.type_label} · {item.max_points} poin</span>
                            </div>
                            <p><span className="text-muted-foreground">Jawaban peserta: </span>{item.answer || <em className="text-muted-foreground">(kosong)</em>}</p>
                            {item.type === 'essay' ? (
                                can('grading.manage') && (
                                    <div className="grid gap-2 sm:grid-cols-[8rem_1fr]">
                                        <Input type="number" step="0.01" min={0} max={item.max_points} placeholder={`0–${item.max_points}`} aria-label="Poin esai" value={form.data.grades[item.question_id]?.points ?? ''} onChange={(e) => form.setData('grades', { ...form.data.grades, [item.question_id]: { ...form.data.grades[item.question_id], points: e.target.value } })} className="h-10" />
                                        <Textarea rows={2} placeholder="Umpan balik (opsional)" value={form.data.grades[item.question_id]?.feedback ?? ''} onChange={(e) => form.setData('grades', { ...form.data.grades, [item.question_id]: { ...form.data.grades[item.question_id], feedback: e.target.value } })} />
                                    </div>
                                )
                            ) : (
                                <p className="flex items-center gap-2">
                                    {item.is_correct ? <CheckCircle2 className="size-4 text-emerald-600" /> : <XCircle className="size-4 text-destructive" />}
                                    <span className="text-muted-foreground">Kunci: {item.key.join(' / ')} · {item.points ?? 0} poin</span>
                                </p>
                            )}
                        </section>
                    ))}
                    {Object.values(form.errors)[0] && <p className="text-sm font-medium text-destructive">{Object.values(form.errors)[0]}</p>}
                    <div className="flex gap-2">
                        {can('grading.manage') && essays.length > 0 && <Button type="submit" disabled={form.processing}>Simpan penilaian esai</Button>}
                        <Button variant="outline" render={<Link href={`/admin/quizzes/${attempt.quiz_id}/attempts`} />}>Kembali</Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
