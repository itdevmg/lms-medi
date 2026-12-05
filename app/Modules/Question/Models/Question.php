<?php

declare(strict_types=1);

namespace App\Modules\Question\Models;

use App\Core\Scope\HasAccessScope;
use App\Models\User;
use App\Modules\Course\Models\Course;
use App\Modules\Question\Enums\QuestionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * Soal bank per course. Organisasi/cabang diturunkan dari course; pembuat ditetapkan sistem.
 *
 * @property int $id
 * @property int $course_id
 * @property QuestionType $type
 * @property string $body
 * @property int $points
 * @property int|null $created_by
 */
#[Fillable(['course_id', 'type', 'body', 'points', 'organization_id', 'branch_id'])]
class Question extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => QuestionType::class];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<QuestionOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position');
    }

    /** Soal yang sudah dipasang di quiz dikunci (tidak diubah/dihapus) agar riwayat ujian tidak berubah. */
    public function isInQuiz(): bool
    {
        return DB::table('quiz_questions')->where('question_id', $this->getKey())->exists();
    }
}
