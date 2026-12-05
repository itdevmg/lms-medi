<?php

declare(strict_types=1);

namespace App\Modules\Organization\Services;

use App\Core\Crud\CrudService;
use App\Core\Scope\ScopeGuard;
use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\Organization\Models\InstructorProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<InstructorProfile> */
final class InstructorProfileService extends CrudService
{
    protected const string LOG_NAME = 'organization';

    protected const string ENTITY = 'instructor_profile';

    protected const array SEARCHABLE = ['employee_number'];

    protected const array SORTABLE = ['employee_number', 'created_at'];

    protected const string DEFAULT_SORT = 'employee_number';

    protected const array FILTERABLE = ['organization_id'];

    protected const array WITH = ['user:id,name,email', 'organization:id,name'];

    public function __construct(
        ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
    ) {
        parent::__construct($audit);
    }

    protected function model(): string
    {
        return InstructorProfile::class;
    }

    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'user_id' => (string) $record->user_id,
            'user_name' => $record->user->name,
            'user_email' => $record->user->email,
            'employee_number' => $record->employee_number,
            'organization_id' => (string) $record->organization_id,
            'organization_name' => $record->organization->name,
        ];
    }

    /** Profil dosen: hanya role Instructor, terikat ke organisasi (bukan cabang) agar dapat mengajar di beberapa cabang. */
    protected function guardSave(array $data, ?Model $record): void
    {
        $this->scopeGuard->check((int) $data['organization_id'], null);
        $user = User::query()->findOrFail((int) ($record === null ? $data['user_id'] : $record->user_id));

        throw_unless($user->hasRole('instructor'), ValidationException::withMessages(['user_id' => 'Pengguna harus berperan Instructor (dosen).']));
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
     * Cabang selalu kosong: dosen terikat ke organisasi.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $data['branch_id'] = null;

        return $data;
    }
}
