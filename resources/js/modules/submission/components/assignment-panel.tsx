import { Download } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { formatDateTime } from '@/lib/format';
import type { AssignmentDetail } from '../types';
import { SubmissionStatusBadge } from './submission-status-badge';
import { SubmitForm } from './submit-form';

/**
 * Isi tugas (instruksi, tenggat, form pengumpulan, riwayat versi sendiri, nilai bila sudah terbit). Dipakai di dalam
 * pemutar course (peserta tetap di halaman yang sama) dan halaman tugas mandiri.
 */
export function AssignmentPanel({ assignment: a }: { assignment: AssignmentDetail }) {
    return (
        <div className="space-y-4">
            <div className="space-y-1">
                <p className="text-sm">
                    Tenggat: <strong>{a.due_at ? formatDateTime(a.due_at) : 'tanpa tenggat'}</strong>
                    {a.is_past_due && <span className="ml-2 text-destructive">(sudah lewat)</span>}
                </p>
                <p className="text-xs text-muted-foreground">
                    Jika terlambat: {a.late_policy_label}
                    {a.late_penalty_percent ? ` (${a.late_penalty_percent}%)` : ''}. {a.allow_resubmit ? 'Boleh dikumpulkan ulang.' : 'Dapat dikumpulkan satu kali.'}
                </p>
            </div>

            {a.description && <p className="whitespace-pre-wrap rounded-lg border bg-card p-4 text-sm">{a.description}</p>}

            {a.can_submit ? (
                <SubmitForm assignmentId={a.id} maxKb={a.max_kb} resubmit={a.submissions.length > 0} />
            ) : (
                a.blocked_reason && <p className="rounded-lg border border-dashed p-4 text-center text-sm text-muted-foreground">{a.blocked_reason}</p>
            )}

            {a.submissions.length > 0 && (
                <section className="space-y-2">
                    <h2 className="font-medium">Riwayat pengumpulan</h2>
                    <ul className="space-y-2">
                        {a.submissions.map((s) => (
                            <li key={s.id} className="space-y-2 rounded-lg border bg-card p-4 text-sm">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="font-medium">Versi {s.version}</span>
                                    <SubmissionStatusBadge status={s.status} />
                                </div>
                                <p className="text-xs text-muted-foreground">{formatDateTime(s.submitted_at)}</p>
                                {s.grade && (
                                    <div className="rounded-md bg-blue-50 p-3 text-blue-900">
                                        <p className="font-semibold">Nilai: {s.grade.final_score} / {a.max_score}{s.grade.is_late && s.grade.final_score < s.grade.score ? ` (nilai awal ${s.grade.score}, dikurangi penalti keterlambatan)` : ''}</p>
                                        {s.grade.feedback && <p className="mt-1 whitespace-pre-wrap">{s.grade.feedback}</p>}
                                    </div>
                                )}
                                {s.body && <p className="whitespace-pre-wrap">{s.body}</p>}
                                {s.url && <a href={s.url} target="_blank" rel="noopener noreferrer" className="block break-all text-primary underline">{s.url}</a>}
                                {s.has_file && (
                                    <Button variant="outline" className="h-11" render={<a href={`/submissions/${s.id}/file`} />}>
                                        <Download data-icon="inline-start" />
                                        {s.original_name}
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}
