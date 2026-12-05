import { Head } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Cloud, CloudOff, Loader2, Timer } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/core/components/confirm-dialog';
import { Button } from '@/core/components/ui/button';
import { Textarea } from '@/core/components/ui/textarea';
import { cn } from 'cn';
import { useExamSession } from '../components/use-exam-session';
import type { SaveState } from '../components/use-exam-session';
import type { TakePayload, TakeQuestion } from '../types';

const clock = (seconds: number) => `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;

function SaveIndicator({ state }: { state: SaveState }) {
    const map = {
        saved: { icon: <Cloud className="size-4" />, label: 'Tersimpan', className: 'text-emerald-600' },
        saving: { icon: <Loader2 className="size-4 animate-spin" />, label: 'Menyimpan…', className: 'text-muted-foreground' },
        offline: { icon: <CloudOff className="size-4" />, label: 'Offline — akan dikirim ulang', className: 'text-destructive' },
        expired: { icon: <CloudOff className="size-4" />, label: 'Sesi berakhir', className: 'text-destructive' },
    }[state];

    return <span className={cn('flex items-center gap-1 text-xs', map.className)}>{map.icon}{map.label}</span>;
}

function QuestionView({ question, value, onChange }: { question: TakeQuestion; value: { option_id: number | null; text: string }; onChange: (patch: { option_id?: number | null; text?: string }, kind: 'option' | 'text') => void }) {
    if (question.options.length > 0) {
        return (
            <div role="radiogroup" className="space-y-2">
                {question.options.map((option) => {
                    const selected = value.option_id === option.id;

                    return (
                        <button
                            key={option.id}
                            type="button"
                            role="radio"
                            aria-checked={selected}
                            onClick={() => onChange({ option_id: option.id }, 'option')}
                            className={cn('flex min-h-12 w-full items-center gap-3 rounded-lg border px-4 py-3 text-left text-sm transition-colors', selected ? 'border-primary bg-primary/10 font-medium' : 'bg-card hover:bg-accent/40')}
                        >
                            <span className={cn('flex size-5 shrink-0 items-center justify-center rounded-full border', selected && 'border-primary bg-primary')}>
                                {selected && <span className="size-2 rounded-full bg-primary-foreground" />}
                            </span>
                            {option.body}
                        </button>
                    );
                })}
            </div>
        );
    }

    return (
        <Textarea
            value={value.text}
            onChange={(e) => onChange({ text: e.target.value }, 'text')}
            rows={question.type === 'essay' ? 8 : 3}
            placeholder={question.type === 'essay' ? 'Tulis jawaban Anda' : 'Jawaban singkat'}
            className="text-base"
        />
    );
}

/** Pengerjaan quiz: satu soal per layar, navigasi bawah besar, hitung mundur server, autosave. Tanpa sidebar agar fokus. */
export default function Take({ attempt }: { attempt: TakePayload }) {
    const { answers, answer, saveState, remaining, submit, retry } = useExamSession(attempt);
    const [index, setIndex] = useState(0);
    const [confirming, setConfirming] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const question = attempt.questions[index];
    const last = index === attempt.questions.length - 1;
    const answered = (id: number) => {
        const a = answers[id];

        return !!a && (a.option_id !== null || a.text.trim() !== '');
    };
    const unanswered = attempt.questions.filter((q) => !answered(q.id)).length;

    return (
        <div className="flex min-h-svh flex-col bg-muted/30">
            <Head title={attempt.title} />

            <header className="sticky top-0 z-20 border-b bg-background/95 px-4 py-2 backdrop-blur-xs">
                <div className="mx-auto flex max-w-2xl items-center justify-between gap-3">
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold">{attempt.title}</p>
                        <SaveIndicator state={saveState} />
                    </div>
                    {remaining !== null && (
                        <span className={cn('flex items-center gap-1 rounded-md px-2 py-1 font-mono text-sm font-semibold tabular-nums', remaining <= 60 ? 'bg-destructive/10 text-destructive' : 'bg-muted')} aria-label="Sisa waktu">
                            <Timer className="size-4" />
                            {clock(remaining)}
                        </span>
                    )}
                </div>
                <nav aria-label="Daftar soal" className="mx-auto mt-2 flex max-w-2xl gap-1.5 overflow-x-auto pb-1">
                    {attempt.questions.map((q, i) => (
                        <button
                            key={q.id}
                            type="button"
                            onClick={() => setIndex(i)}
                            aria-label={`Soal ${i + 1}${answered(q.id) ? ' (terjawab)' : ''}`}
                            aria-current={i === index ? 'step' : undefined}
                            className={cn('size-9 shrink-0 rounded-md border text-xs font-medium', i === index ? 'border-primary bg-primary text-primary-foreground' : answered(q.id) ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'bg-card text-muted-foreground')}
                        >
                            {i + 1}
                        </button>
                    ))}
                </nav>
            </header>

            {saveState === 'expired' && (
                <div role="alert" className="border-b border-destructive/30 bg-destructive/10 px-4 py-3 text-sm">
                    <div className="mx-auto flex max-w-2xl flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <p>Sesi login Anda berakhir. <strong>Jawaban Anda aman di perangkat ini.</strong> Masuk lagi di tab baru, lalu kembali ke sini dan tekan Kirim ulang.</p>
                        <div className="flex gap-2">
                            <Button className="h-11" render={<a href="/login" target="_blank" rel="noopener noreferrer" />}>Masuk lagi</Button>
                            <Button variant="outline" className="h-11" onClick={retry}>Kirim ulang</Button>
                        </div>
                    </div>
                </div>
            )}

            <main className="mx-auto w-full max-w-2xl flex-1 space-y-4 p-4 pb-28">
                <div className="flex items-center justify-between text-xs text-muted-foreground">
                    <span>Soal {index + 1} dari {attempt.questions.length}</span>
                    <span>{question.points} poin</span>
                </div>
                <p className="whitespace-pre-wrap text-base font-medium leading-relaxed">{question.body}</p>
                <QuestionView
                    key={question.id}
                    question={question}
                    value={answers[question.id] ?? { option_id: null, text: '' }}
                    onChange={(patch, kind) => answer(question.id, patch, kind)}
                />
            </main>

            <footer className="fixed inset-x-0 bottom-0 z-20 border-t bg-background/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur-xs">
                <div className="mx-auto flex max-w-2xl gap-3">
                    <Button variant="outline" className="h-12 flex-1" disabled={index === 0} onClick={() => setIndex(index - 1)}>
                        <ChevronLeft data-icon="inline-start" />
                        Sebelumnya
                    </Button>
                    {last ? (
                        <Button className="h-12 flex-1" onClick={() => setConfirming(true)}>
                            Kumpulkan
                        </Button>
                    ) : (
                        <Button className="h-12 flex-1" onClick={() => setIndex(index + 1)}>
                            Berikutnya
                            <ChevronRight data-icon="inline-end" />
                        </Button>
                    )}
                </div>
            </footer>

            <ConfirmDialog
                open={confirming}
                onOpenChange={setConfirming}
                onConfirm={async () => {
                    setSubmitting(true);
                    await submit();
                    setSubmitting(false);
                    setConfirming(false);
                }}
                processing={submitting}
                keepOpenOnConfirm
                title="Kumpulkan jawaban?"
                description={unanswered > 0 ? `${unanswered} soal belum terjawab. Setelah dikumpulkan, jawaban tidak dapat diubah.` : 'Setelah dikumpulkan, jawaban tidak dapat diubah.'}
                confirmLabel="Ya, kumpulkan"
                showPermanentWarning={false}
            />
        </div>
    );
}
