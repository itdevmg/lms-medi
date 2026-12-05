<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu jawaban per (attempt, soal). Ditulis hanya oleh QuizAttemptService (upsert idempoten).
 *
 * @property int $attempt_id
 * @property int $question_id
 * @property int|null $option_id
 * @property string|null $text
 * @property int $seq
 * @property bool|null $is_correct
 * @property string|null $points
 * @property string|null $feedback
 */
class QuizAnswer extends Model {}
