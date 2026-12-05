<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Models;

use App\Core\Scope\HasAccessScope;
use App\Models\User;
use App\Modules\Attempt\Enums\AttemptStatus;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Seluruh atribut ditetapkan sistem lewat QuizAttemptService (waktu = waktu server). `layout` menyimpan urutan soal
 * dan opsi hasil acak untuk attempt ini (soal, tipe, dan urutan opsi) — tanpa kunci jawaban.
 *
 * @property int $id
 * @property int $quiz_id
 * @property int $user_id
 * @property int $attempt_no
 * @property AttemptStatus $status
 * @property Carbon $started_at
 * @property Carbon|null $deadline_at
 * @property Carbon|null $submitted_at
 * @property bool $timed_out
 * @property string|null $score
 * @property string|null $max_score
 * @property Carbon|null $graded_at
 * @property array{questions: list<int>, types: array<int, string>, options: array<int, list<int>>} $layout
 */
class QuizAttempt extends Model
{
    use HasAccessScope;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => AttemptStatus::class, 'started_at' => 'datetime', 'deadline_at' => 'datetime', 'submitted_at' => 'datetime', 'timed_out' => 'boolean', 'layout' => 'array'];
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<QuizAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class, 'attempt_id');
    }

    public function isInProgress(): bool
    {
        return $this->status === AttemptStatus::InProgress;
    }
}
