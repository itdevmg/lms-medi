import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/core/components/ui/button';
import { formatDateTime } from '@/lib/format';
import type { QuizDetail } from '../types';

/**
 * Isi quiz (aturan, petunjuk, riwayat attempt, tombol mulai/lanjutkan). Dipakai di dalam pemutar course (peserta tetap di
 * halaman yang sama) dan halaman quiz mandiri. Mengerjakan ujian membuka layar fokus penuh lalu kembali ke sini.
 */
export function QuizPanel({ quiz }: { quiz: QuizDetail }) {
    const [starting, setStarting] = useState(false);
    const resume = quiz.in_progress_attempt !== null;

    return (
        <div className="space-y-4">
            <dl className="grid grid-cols-2 gap-3 rounded-lg border bg-card p-4 text-sm sm:grid-cols-4">
                <div><dt className="text-muted-foreground">Batas waktu</dt><dd className="font-medium">{quiz.time_limit_min ? `${quiz.time_limit_min} menit` : 'Tanpa batas'}</dd></div>
                <div><dt className="text-muted-foreground">Maksimum attempt</dt><dd className="font-medium">{quiz.max_attempts}</dd></div>
                <div><dt className="text-muted-foreground">Nilai lulus</dt><dd className="font-medium">{quiz.passing_score}%</dd></div>
                <div><dt className="text-muted-foreground">Ditutup</dt><dd className="font-medium">{quiz.available_until ? formatDateTime(quiz.available_until) : '-'}</dd></div>
            </dl>

            {quiz.instructions && <p className="whitespace-pre-wrap rounded-lg border bg-card p-4 text-sm">{quiz.instructions}</p>}

            {quiz.can_start ? (
                <div className="space-y-2">
                    <Button className="h-12 w-full text-base sm:w-auto sm:px-10" disabled={starting} onClick={() => { setStarting(true); router.post(`/my/quizzes/${quiz.id}/start`, {}, { onFinish: () => setStarting(false) }); }}>
                        {resume ? 'Lanjutkan' : 'Mulai Quiz'}
                    </Button>
                    {!resume && quiz.time_limit_min && <p className="text-xs text-muted-foreground">Waktu mulai berjalan begitu Anda menekan Mulai dan dihitung oleh server. Jawaban tersimpan otomatis.</p>}
                </div>
            ) : (
                quiz.blocked_reason && <p className="rounded-lg border border-dashed p-4 text-center text-sm text-muted-foreground">{quiz.blocked_reason}</p>
            )}

            {quiz.attempts.length > 0 && (
                <section className="space-y-2">
                    <h2 className="font-medium">Riwayat attempt</h2>
                    <ul className="space-y-2">
                        {quiz.attempts.map((a) => (
                            <li key={a.id} className="flex items-center justify-between gap-2 rounded-lg border bg-card p-4 text-sm">
                                <div>
                                    <p className="font-medium">Attempt {a.attempt_no}</p>
                                    <p className="text-xs text-muted-foreground">{formatDateTime(a.started_at)}{a.timed_out ? ' · waktu habis' : ''}</p>
                                </div>
                                <span className="text-right text-xs text-muted-foreground">
                                    {a.status_label}
                                    {a.score && <strong className="block text-sm text-foreground">{a.score.points} / {a.score.max}{a.score.passed ? ' · Lulus' : ' · Belum lulus'}</strong>}
                                </span>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}
