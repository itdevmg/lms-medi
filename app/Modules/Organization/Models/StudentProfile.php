<?php

declare(strict_types=1);

namespace App\Modules\Organization\Models;

use App\Core\Scope\HasAccessScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Data domain mahasiswa, dipisah dari tabel users.
 *
 * @property int $id
 * @property int $user_id
 * @property string $nim
 * @property int $study_program_id
 * @property int $cohort_year
 */
#[Fillable(['user_id', 'nim', 'study_program_id', 'cohort_year', 'organization_id', 'branch_id'])]
class StudentProfile extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<StudyProgram, $this> */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }
}
