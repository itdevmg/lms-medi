<?php

declare(strict_types=1);

namespace App\Modules\Organization\Services;

use App\Core\Crud\CrudService;
use App\Modules\Organization\Models\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<StudyProgram> */
final class StudyProgramService extends CrudService
{
    protected const string LOG_NAME = 'organization';

    protected const string ENTITY = 'study_program';

    protected const array SEARCHABLE = ['code', 'name'];

    protected const array SORTABLE = ['code', 'name', 'degree', 'created_at'];

    protected const array FILTERABLE = ['organization_id', 'degree'];

    protected const array WITH = ['organization:id,name'];

    protected function model(): string
    {
        return StudyProgram::class;
    }

    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'organization_id' => (string) $record->organization_id,
            'organization_name' => $record->organization->name,
            'code' => $record->code,
            'name' => $record->name,
            'degree' => $record->degree->value,
            'degree_label' => $record->degree->label(),
        ];
    }

    protected function guardDelete(Model $record): void
    {
        if ($record->studentProfiles()->exists()) {
            throw ValidationException::withMessages(['record' => 'Program studi masih dipakai profil mahasiswa.']);
        }
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function options(): array
    {
        return StudyProgram::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (StudyProgram $p): array => ['value' => (string) $p->id, 'label' => $p->name])->values()->all();
    }
}
