<?php

declare(strict_types=1);

namespace App\Modules\Organization\Services;

use App\Core\Crud\CrudService;
use App\Core\Scope\ScopeGuard;
use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Organization\Models\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<StudentProfile> */
final class StudentProfileService extends CrudService
{
    protected const string LOG_NAME = 'organization';

    protected const string ENTITY = 'student_profile';

    protected const array SEARCHABLE = ['nim'];

    protected const array SORTABLE = ['nim', 'cohort_year', 'created_at'];

    protected const string DEFAULT_SORT = 'nim';

    protected const array FILTERABLE = ['study_program_id', 'cohort_year', 'branch_id'];

    protected const array WITH = ['user:id,name,email', 'studyProgram:id,name', 'branch:id,name'];

    public function __construct(
        ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
    ) {
        parent::__construct($audit);
    }

    protected function model(): string
    {
        return StudentProfile::class;
    }

    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'user_id' => (string) $record->user_id,
            'user_name' => $record->user->name,
            'user_email' => $record->user->email,
            'nim' => $record->nim,
            'study_program_id' => (string) $record->study_program_id,
            'study_program_name' => $record->studyProgram->name,
            'cohort_year' => (string) $record->cohort_year,
            'branch_id' => $record->branch_id === null ? '' : (string) $record->branch_id,
            'branch_name' => $record->branch?->name,
        ];
    }

    /** Hanya pengguna ber-role student yang boleh memiliki profil mahasiswa (user_id hanya ada saat membuat). */
    protected function guardSave(array $data, ?Model $record): void
    {
        throw_if(blank($data['branch_id'] ?? null), ValidationException::withMessages(['branch_id' => 'Cabang wajib dipilih untuk mahasiswa.']));
        $this->scopeGuard->check($data['organization_id'], (int) $data['branch_id']);

        if ($record !== null) {
            return;
        }

        $isStudent = User::role('student')->whereKey($data['user_id'])->exists();
        throw_unless($isStudent, ValidationException::withMessages(['user_id' => 'Pengguna harus memiliki role Student.']));
    }

    public function create(array $data, User $actor): Model
    {
        return parent::create($this->normalize($data), $actor);
    }

    public function update(int $id, array $data, User $actor): Model
    {
        return parent::update($id, $this->normalize($data), $actor);
    }

    /**
     * Organisasi diturunkan dari program studi (tidak pernah dari input).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $program = StudyProgram::query()->findOrFail((int) $data['study_program_id']);
        $data['organization_id'] = $program->organization_id;
        $data['branch_id'] = blank($data['branch_id'] ?? null) ? null : (int) $data['branch_id'];

        return $data;
    }
}
