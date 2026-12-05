<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use App\Core\Scope\HasAccessScope;
use App\Modules\Academic\Models\Semester;
use App\Modules\Course\Models\Course;
use App\Modules\Organization\Models\StudyProgram;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Satu matkul dalam paket program studi + semester. Ditetapkan admin pusat (organisasi diturunkan dari program studi).
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $semester_id
 * @property int $course_id
 */
#[Fillable(['study_program_id', 'semester_id', 'course_id', 'organization_id'])]
class CurriculumItem extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return BelongsTo<StudyProgram, $this> */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /** @return BelongsTo<Semester, $this> */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
