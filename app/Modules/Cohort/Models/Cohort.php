<?php

declare(strict_types=1);

namespace App\Modules\Cohort\Models;

use App\Core\Scope\HasAccessScope;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Organization\Models\StudyProgram;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Rombongan = program studi + angkatan + cabang yang sama. Anggota adalah profil mahasiswa yang cocok.
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $cohort_year
 * @property string $name
 */
#[Fillable(['study_program_id', 'cohort_year', 'name', 'organization_id', 'branch_id'])]
class Cohort extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return BelongsTo<StudyProgram, $this> */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /** @return Builder<StudentProfile> */
    public function memberProfiles(): Builder
    {
        return StudentProfile::query()->where('study_program_id', $this->study_program_id)->where('cohort_year', $this->cohort_year)->where('branch_id', $this->branch_id);
    }
}
