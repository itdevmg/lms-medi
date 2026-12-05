<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom\Models;

use App\Core\Scope\HasAccessScope;
use App\Models\User;
use App\Modules\Academic\Models\Semester;
use App\Modules\ClassRoom\Enums\ClassStatus;
use App\Modules\Course\Models\Course;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class adalah penawaran satu course untuk satu cabang pada satu semester.
 *
 * @property int $id
 * @property int $course_id
 * @property string $name
 * @property int|null $semester_id
 * @property int|null $capacity
 * @property ClassStatus $status
 * @property int|null $cohort_id
 */
#[Fillable(['course_id', 'name', 'semester_id', 'capacity', 'status', 'organization_id', 'branch_id'])]
class ClassRoom extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    protected $table = 'classes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => ClassStatus::class];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<Semester, $this> */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_instructors', 'class_id', 'user_id')->withTimestamps();
    }
}
