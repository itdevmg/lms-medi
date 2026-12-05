import { Link, useForm } from '@inertiajs/react';
import { Download } from 'lucide-react';
import type { FormEventHandler } from 'react';
import { Field } from '@/core/components/form/field';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Textarea } from '@/core/components/ui/textarea';
import { usePermission } from '@/core/hooks/use-permission';
import AppLayout from '@/core/layouts/authenticated-layout';
import { formatDateTime } from '@/lib/format';

interface Props {
    assignment: { id: number; title: string; max_score: number; late_policy_label: string; late_penalty_percent: number | null; allow_resubmit: boolean };
    submission: { id: number; student: { name: string; email: string }; version: number; is_late: boolean; submitted_at: string; body: string; url: string; has_file: boolean; original_name: string; status_label: string; score: string; final_score: number | null; feedback: string };
}

export default function Grade({ assignment: a, submission: s }: Props) {
    const { can } = usePermission();
    const form = useForm({ score: s.score, feedback: s.feedback, return_for_revision: '0' });
    const submit = (revision: boolean): FormEventHandler => (e) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, return_for_revision: revision ? '1' : '0' }));
        form.put(`/admin/submissions/${s.id}/grade`);
    };

    return (
        <AppLayout title="Nilai pengumpulan" breadcrumbs={[{ label: 'Assignments' }, { label: a.title, href: `/admin/assignments/${a.id}/submissions` }, { label: s.student.name }]}>
            <div className="max-w-2xl space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">{a.title}</h1>
                    <p className="text-sm text-muted-foreground">{s.student.name} ({s.student.email}) · versi {s.version} · {formatDateTime(s.submitted_at)}{s.is_late ? ' · TERLAMBAT' : ''} · {s.status_label}</p>
                </div>
                <div className="space-y-2 rounded-lg border bg-card p-4 text-sm">
                    {s.body && <p className="whitespace-pre-wrap">{s.body}</p>}
                    {s.url && <a href={s.url} target="_blank" rel="noopener noreferrer" className="block break-all text-primary underline">{s.url}</a>}
                    {s.has_file && <Button variant="outline" render={<a href={`/submissions/${s.id}/file`} />}><Download data-icon="inline-start" />{s.original_name}</Button>}
                </div>
                {can('grading.manage') && (
                    <form className="space-y-4 rounded-lg border bg-card p-4" noValidate>
                        <Field label={`Nilai (0–${a.max_score})`} htmlFor="score" error={form.errors.score}>
                            <Input id="score" type="number" step="0.01" value={form.data.score} onChange={(e) => form.setData('score', e.target.value)} className="h-10 w-32" />
                        </Field>
                        {s.is_late && a.late_penalty_percent !== null && <p className="text-xs text-amber-700">Terlambat: nilai akhir dikurangi {a.late_penalty_percent}% ({a.late_policy_label}).</p>}
                        {s.final_score !== null && <p className="text-sm">Nilai akhir tersimpan: <strong>{s.final_score}</strong></p>}
                        <Field label="Umpan balik" htmlFor="feedback" error={form.errors.feedback}>
                            <Textarea id="feedback" rows={4} value={form.data.feedback} onChange={(e) => form.setData('feedback', e.target.value)} />
                        </Field>
                        {form.errors.return_for_revision && <p className="text-xs font-medium text-destructive">{form.errors.return_for_revision}</p>}
                        <div className="flex flex-wrap gap-2">
                            <Button onClick={submit(false)} disabled={form.processing}>Simpan nilai</Button>
                            {a.allow_resubmit && <Button variant="outline" onClick={submit(true)} disabled={form.processing}>Kembalikan untuk revisi</Button>}
                            <Button variant="ghost" render={<Link href={`/admin/assignments/${a.id}/submissions`} />}>Batal</Button>
                        </div>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
