<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Services;

use App\Models\User;
use App\Modules\Attempt\Enums\AttemptStatus;
use App\Modules\Attempt\Events\AttemptGraded;
use App\Modules\Attempt\Events\AttemptSubmitted;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\Question\Enums\QuestionType;
use App\Modules\Quiz\Models\Quiz;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Perintah attempt (doc/security/07 §2, §7): waktu mulai/batas/selesai ditetapkan SERVER; satu attempt berjalan per
 * peserta per quiz; autosave memakai upsert (aman bila terkirim ganda atau tiba tidak berurutan); submit idempoten.
 * Hak mengerjakan (enrollment aktif, quiz terbit) diperiksa QuizPolicy di controller; kepemilikan attempt di `findMine`.
 */
final class QuizAttemptService
{
    /** Toleransi jaringan (detik) setelah batas waktu sebelum jawaban ditolak / attempt ditutup paksa. */
    private const GRACE_SECONDS = 5;

    public function __construct(
        private readonly ActivityLogger $audit,
        private readonly AttemptLayout $layout,
    ) {}

    /** Attempt milik peserta sendiri; milik orang lain tampak tidak ada (404). */
    public function findMine(int $id, User $user): QuizAttempt
    {
        return QuizAttempt::query()->where('user_id', $user->getKey())->findOrFail($id);
    }

    /** Mulai attempt baru, atau lanjutkan yang sedang berjalan (idempoten terhadap klik ganda). */
    public function start(Quiz $quiz, User $user): QuizAttempt
    {
        throw_unless($quiz->isOpenNow(), ValidationException::withMessages(['quiz' => 'Quiz belum dibuka atau sudah ditutup.']));

        try {
            return DB::transaction(fn (): QuizAttempt => $this->startLocked($quiz, $user));
        } catch (UniqueConstraintViolationException) {
            // Dua permintaan mulai bersamaan: yang kalah memakai attempt yang dibuat pemenang.
            return QuizAttempt::query()->where('quiz_id', $quiz->getKey())->where('user_id', $user->getKey())->where('status', AttemptStatus::InProgress->value)->firstOrFail();
        }
    }

    public function saveAnswer(QuizAttempt $attempt, int $questionId, ?int $optionId, ?string $text, int $seq): void
    {
        $this->closeIfExpired($attempt);
        throw_unless($attempt->isInProgress(), ValidationException::withMessages(['attempt' => 'closed']));

        $layout = $attempt->layout;
        throw_unless(in_array($questionId, $layout['questions'], true), ValidationException::withMessages(['question_id' => 'Soal bukan bagian dari attempt ini.']));

        $type = QuestionType::from($layout['types'][$questionId]);
        if ($type->picksOption()) {
            throw_if($optionId !== null && ! in_array($optionId, $layout['options'][$questionId] ?? [], true), ValidationException::withMessages(['option_id' => 'Opsi tidak valid untuk soal ini.']));
            $text = null;
        } else {
            $optionId = null;
            $text = filled($text) ? $text : null;
        }

        $now = now();
        $values = ['option_id' => $optionId, 'text' => $text, 'seq' => $seq, 'answered_at' => $now, 'updated_at' => $now];
        $key = ['attempt_id' => $attempt->getKey(), 'question_id' => $questionId];

        // Insert-or-ignore lalu update bersyarat: pengiriman ganda tidak membuat duplikat, dan kiriman lama
        // (seq lebih kecil) yang tiba terlambat tidak menimpa jawaban yang lebih baru.
        DB::table('quiz_answers')->insertOrIgnore($key + $values + ['created_at' => $now]);
        DB::table('quiz_answers')->where($key)->where('seq', '<=', $seq)->update($values);
    }

    /** Kumpulkan attempt. Idempoten: memanggil ulang pada attempt yang sudah dikumpulkan tidak mengubah apa pun. */
    public function submit(QuizAttempt $attempt): QuizAttempt
    {
        $submitted = false;
        $result = DB::transaction(function () use ($attempt, &$submitted): QuizAttempt {
            $locked = QuizAttempt::query()->whereKey($attempt->getKey())->lockForUpdate()->firstOrFail();
            if (! $locked->isInProgress()) {
                return $locked;
            }

            $locked->forceFill([
                'status' => AttemptStatus::Submitted,
                'submitted_at' => now(),
                'timed_out' => $this->isExpired($locked),
            ])->save();
            $this->audit->log('attempt', 'attempt.submitted', $locked, ['quiz_id' => $locked->quiz_id, 'attempt_no' => $locked->attempt_no, 'timed_out' => $locked->timed_out], $locked->user);
            $submitted = true;

            return $locked;
        });

        // Setelah commit: penilaian otomatis (hanya sekali, pada pengumpulan pertama).
        if ($submitted) {
            event(new AttemptSubmitted($result->getKey()));
            $result->refresh();

            // Dinilai otomatis? Umumkan setelah pendengar Submitted selesai, agar urutan riwayat benar (dikumpulkan → selesai).
            if ($result->status === AttemptStatus::Graded) {
                event(new AttemptGraded($result->getKey()));
            }
        }

        return $result;
    }

    /** Menutup attempt yang melewati batas waktu. @return bool true bila baru saja ditutup */
    public function closeIfExpired(QuizAttempt $attempt): bool
    {
        if (! $attempt->isInProgress() || ! $this->isExpired($attempt)) {
            return false;
        }

        $closed = $this->submit($attempt);
        $attempt->setRawAttributes($closed->getAttributes(), true);

        return true;
    }

    /** Menambah waktu attempt yang SEDANG berjalan (mis. gangguan teknis). Tercatat di audit. */
    public function extendTime(QuizAttempt $attempt, int $minutes, User $actor): void
    {
        $this->closeIfExpired($attempt);
        throw_unless($attempt->isInProgress() && $attempt->deadline_at !== null, ValidationException::withMessages(['minutes' => 'Hanya attempt yang masih berjalan dan berbatas waktu yang dapat diperpanjang. Untuk attempt yang sudah ditutup, beri attempt tambahan.']));

        $old = $attempt->deadline_at;
        $new = ($old->isFuture() ? $old : now())->copy()->addMinutes($minutes);
        $attempt->forceFill(['deadline_at' => $new])->save();
        $this->audit->log('attempt', 'attempt.time_extended', $attempt, ['quiz_id' => $attempt->quiz_id, 'user_id' => $attempt->user_id, 'minutes' => $minutes, 'old' => $old->toDateTimeString(), 'new' => $new->toDateTimeString()], $actor);
    }

    /** Menambah jatah attempt satu peserta (attempt lama tetap, tidak ditimpa). Tercatat di audit. */
    public function grantExtraAttempt(Quiz $quiz, User $student, User $actor): void
    {
        DB::transaction(function () use ($quiz, $student, $actor): void {
            $row = DB::table('quiz_extra_attempts')->where('quiz_id', $quiz->getKey())->where('user_id', $student->getKey())->lockForUpdate()->first();
            $extra = ($row === null ? 0 : (int) $row->extra) + 1;
            throw_if($extra > 5, ValidationException::withMessages(['user_id' => 'Tambahan attempt maksimum 5 per peserta.']));

            DB::table('quiz_extra_attempts')->updateOrInsert(
                ['quiz_id' => $quiz->getKey(), 'user_id' => $student->getKey()],
                ['extra' => $extra, 'granted_by' => $actor->getKey(), 'updated_at' => now(), 'created_at' => $row === null ? now() : $row->created_at],
            );
            $this->audit->log('attempt', 'attempt.extra_granted', $quiz, ['user_id' => $student->getKey(), 'extra_total' => $extra], $actor);
        });
    }

    /** Menutup semua attempt berjalan yang melewati batas waktu + toleransi (dipanggil scheduler). @return int jumlah ditutup */
    public function closeAllExpired(): int
    {
        $closed = 0;
        QuizAttempt::withoutGlobalScopes()
            ->where('status', AttemptStatus::InProgress->value)
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<', now()->subSeconds(self::GRACE_SECONDS))
            ->orderBy('id')
            ->chunkById(100, function ($attempts) use (&$closed): void {
                foreach ($attempts as $attempt) {
                    $closed += $this->closeIfExpired($attempt) ? 1 : 0;
                }
            });

        return $closed;
    }

    /** Sisa waktu menurut server (detik), null bila tanpa batas waktu. */
    public function remainingSeconds(QuizAttempt $attempt): ?int
    {
        return $attempt->deadline_at === null ? null : max(0, (int) floor(now()->diffInSeconds($attempt->deadline_at, false)));
    }

    private function startLocked(Quiz $quiz, User $user): QuizAttempt
    {
        $attempts = QuizAttempt::query()->where('quiz_id', $quiz->getKey())->where('user_id', $user->getKey())->lockForUpdate()->get();

        $open = $attempts->first(fn (QuizAttempt $a): bool => $a->isInProgress());
        if ($open !== null) {
            if (! $this->closeIfExpired($open)) {
                return $open;
            }
            $attempts = $attempts->fresh();
        }

        $limit = $quiz->max_attempts + (int) DB::table('quiz_extra_attempts')->where('quiz_id', $quiz->getKey())->where('user_id', $user->getKey())->value('extra');
        throw_if($attempts->count() >= $limit, ValidationException::withMessages(['quiz' => "Batas attempt tercapai ({$attempts->count()} dari {$limit})."]));

        $attempt = new QuizAttempt;
        $attempt->forceFill([
            'quiz_id' => $quiz->getKey(),
            'user_id' => $user->getKey(),
            'organization_id' => $quiz->organization_id,
            'branch_id' => $quiz->branch_id,
            'attempt_no' => $attempts->count() + 1,
            'status' => AttemptStatus::InProgress,
            'started_at' => now(),
            'deadline_at' => $this->deadline($quiz),
            'layout' => $this->layout->build($quiz),
        ])->save();

        $this->audit->log('attempt', 'attempt.started', $attempt, ['quiz_id' => $quiz->getKey(), 'attempt_no' => $attempt->attempt_no], $user);

        return $attempt;
    }

    /** Batas = waktu mulai + durasi, tetapi tidak melewati waktu tutup quiz. */
    private function deadline(Quiz $quiz): ?CarbonInterface
    {
        $deadline = $quiz->time_limit_min === null ? null : now()->addMinutes($quiz->time_limit_min);

        return ($quiz->available_until !== null && ($deadline === null || $quiz->available_until->lessThan($deadline))) ? $quiz->available_until : $deadline;
    }

    private function isExpired(QuizAttempt $attempt): bool
    {
        return $attempt->deadline_at !== null && now()->greaterThan($attempt->deadline_at->copy()->addSeconds(self::GRACE_SECONDS));
    }
}
