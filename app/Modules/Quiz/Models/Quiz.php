<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Models;

use App\Core\Scope\HasAccessScope;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Question\Models\Question;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Organisasi/cabang diturunkan dari class; pembuat ditetapkan sistem.
 *
 * @property int $id
 * @property int $class_id
 * @property int|null $course_module_id
 * @property string $title
 * @property string|null $instructions
 * @property int|null $time_limit_min
 * @property int $max_attempts
 * @property int $passing_score
 * @property Carbon|null $available_from
 * @property Carbon|null $available_until
 * @property bool $shuffle_questions
 * @property bool $shuffle_options
 * @property int|null $questions_per_attempt
 * @property bool $is_published
 */
#[Fillable(['class_id', 'course_module_id', 'title', 'instructions', 'time_limit_min', 'max_attempts', 'passing_score', 'available_from', 'available_until', 'shuffle_questions', 'shuffle_options', 'questions_per_attempt', 'is_published', 'organization_id', 'branch_id'])]
class Quiz extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['available_from' => 'datetime', 'available_until' => 'datetime', 'shuffle_questions' => 'boolean', 'shuffle_options' => 'boolean', 'is_published' => 'boolean'];
    }

    /** @return BelongsTo<ClassRoom, $this> */
    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    /** @return BelongsToMany<Question, $this> */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'quiz_questions')->withPivot('position')->orderByPivot('position');
    }

    public function isOpenNow(): bool
    {
        return ($this->available_from === null || now()->greaterThanOrEqualTo($this->available_from))
            && ($this->available_until === null || now()->lessThanOrEqualTo($this->available_until));
    }

    /** Sudah ada yang mengerjakan: pengaturan ujian yang memengaruhi hasil dikunci. */
    public function hasAttempts(): bool
    {
        return DB::table('quiz_attempts')->where('quiz_id', $this->getKey())->exists();
    }
}
