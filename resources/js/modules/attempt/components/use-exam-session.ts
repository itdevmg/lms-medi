import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { postJson } from '@/lib/post-json';
import type { StoredAnswer, TakePayload } from '../types';

export type SaveState = 'saved' | 'saving' | 'offline' | 'expired';

type Pending = { question_id: number; option_id: number | null; text: string; seq: number };
type SaveResponse = { remaining_seconds: number | null };

const FLUSH_DEBOUNCE_MS = { option: 150, text: 700 };
const RETRY_MS = 5000;

/**
 * Sesi ujian di browser: jawaban, nomor kirim (seq), autosave berjeda, antrean cadangan di localStorage yang
 * dikirim ulang saat koneksi kembali, dan hitung mundur yang berpatokan pada sisa waktu dari SERVER (bukan jam perangkat).
 * Jawaban yang diterima server tetap benar walau kiriman datang terlambat/ganda (upsert + seq di server).
 */
export function useExamSession(attempt: TakePayload) {
    const storageKey = `attempt:${attempt.id}`;
    const [answers, setAnswers] = useState<Record<number, StoredAnswer>>(attempt.answers);
    const [saveState, setSaveState] = useState<SaveState>('saved');
    const [remaining, setRemaining] = useState<number | null>(attempt.remaining_seconds);
    const seq = useRef(attempt.last_seq);
    const pending = useRef<Map<number, Pending>>(new Map());
    const deadline = useRef<number | null>(attempt.remaining_seconds === null ? null : performance.now() + attempt.remaining_seconds * 1000);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const flushing = useRef(false);
    const closed = useRef(false);

    const persist = () => {
        try {
            localStorage.setItem(storageKey, JSON.stringify([...pending.current.values()]));
        } catch {
            // penyimpanan penuh/diblokir: autosave ke server tetap berjalan
        }
    };

    const finish = useCallback(() => {
        if (closed.current) return;
        closed.current = true;
        router.post(`/my/attempts/${attempt.id}/submit`);
    }, [attempt.id]);

    const flush = useCallback(async () => {
        if (flushing.current || closed.current) return;
        flushing.current = true;
        setSaveState('saving');

        for (const item of [...pending.current.values()]) {
            const result = await postJson<SaveResponse>(`/my/attempts/${attempt.id}/answers`, item);

            if (result.status === 401 || result.status === 419) {
                // Sesi login berakhir: jangan mengulang terus. Jawaban tetap aman di antrean lokal sampai peserta masuk lagi.
                setSaveState('expired');
                flushing.current = false;

                return;
            }
            if (result.status === 0 || result.status >= 500) {
                setSaveState('offline');
                flushing.current = false;
                timer.current = setTimeout(() => void flush(), RETRY_MS);

                return;
            }
            if (result.status === 422 || result.status === 404) {
                // Attempt sudah ditutup server (waktu habis/dikumpulkan): lanjut ke halaman ringkasan.
                pending.current.clear();
                persist();
                finish();

                return;
            }
            if (pending.current.get(item.question_id)?.seq === item.seq) {
                pending.current.delete(item.question_id);
            }
            if (result.data?.remaining_seconds != null) {
                deadline.current = performance.now() + result.data.remaining_seconds * 1000;
            }
        }

        persist();
        flushing.current = false;
        setSaveState(pending.current.size === 0 ? 'saved' : 'saving');
        if (pending.current.size > 0) void flush();
    }, [attempt.id, finish]);

    const schedule = useCallback((delay: number) => {
        if (timer.current) clearTimeout(timer.current);
        timer.current = setTimeout(() => void flush(), delay);
    }, [flush]);

    const answer = (questionId: number, patch: Partial<StoredAnswer>, kind: 'option' | 'text') => {
        const next: StoredAnswer = { ...(answers[questionId] ?? { option_id: null, text: '' }), ...patch };
        setAnswers((prev) => ({ ...prev, [questionId]: next }));
        seq.current += 1;
        pending.current.set(questionId, { question_id: questionId, option_id: next.option_id, text: next.text, seq: seq.current });
        persist();
        setSaveState('saving');
        schedule(FLUSH_DEBOUNCE_MS[kind]);
    };

    // Pulihkan antrean yang belum terkirim (mis. halaman dimuat ulang saat offline) dan kirim ulang.
    useEffect(() => {
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey) ?? '[]') as Pending[];
            saved.forEach((item) => {
                seq.current = Math.max(seq.current, item.seq);
                pending.current.set(item.question_id, item);
                setAnswers((prev) => ({ ...prev, [item.question_id]: { option_id: item.option_id, text: item.text } }));
            });
            if (saved.length > 0) schedule(0);
        } catch {
            // data cadangan rusak: abaikan
        }

        const online = () => schedule(0);
        window.addEventListener('online', online);

        return () => window.removeEventListener('online', online);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    // Hitung mundur dari sisa waktu server; habis → kumpulkan otomatis.
    useEffect(() => {
        if (deadline.current === null) return;
        const tick = setInterval(() => {
            const left = Math.max(0, Math.ceil(((deadline.current ?? 0) - performance.now()) / 1000));
            setRemaining(left);
            if (left === 0) {
                clearInterval(tick);
                void flush().finally(finish);
            }
        }, 1000);

        return () => clearInterval(tick);
    }, [flush, finish]);

    // Peringatan bila ada jawaban yang belum terkirim saat halaman akan ditutup.
    useEffect(() => {
        const warn = (event: BeforeUnloadEvent) => {
            if (pending.current.size > 0) event.preventDefault();
        };
        window.addEventListener('beforeunload', warn);

        return () => window.removeEventListener('beforeunload', warn);
    }, []);

    /** Kirim ulang antrean (mis. setelah peserta masuk lagi di tab lain). */
    const retry = () => {
        setSaveState('saving');
        schedule(0);
    };

    const submit = async () => {
        if (timer.current) clearTimeout(timer.current);
        await flush();
        if (pending.current.size === 0) {
            try {
                localStorage.removeItem(storageKey);
            } catch {
                // abaikan
            }
            finish();
        }
    };

    return { answers, answer, saveState, remaining, submit, retry };
}
