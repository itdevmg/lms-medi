<?php

declare(strict_types=1);

namespace App\Modules\Cohort\Services;

use App\Core\Crud\CrudService;
use App\Core\Scope\ScopeGuard;
use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Cohort\Models\Cohort;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<Cohort> */
final class CohortService extends CrudService
{
    protected const string LOG_NAME = 'cohort';

    protected const string ENTITY = 'cohort';

    protected const array SEARCHABLE = ['name'];

    protected const array SORTABLE = ['name', 'cohort_year', 'created_at'];

    protected const string DEFAULT_SORT = 'cohort_year';

    protected const array FILTERABLE = ['study_program_id', 'branch_id', 'cohort_year'];

    protected const array WITH = ['studyProgram:id,name,code', 'branch:id,name'];

    public function __construct(
        ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
    ) {
        parent::__construct($audit);
    }

    protected function model(): string
    {
        return Cohort::class;
    }

    /**
     * Pilihan program studi (beserta organisasinya) untuk form.
     *
     * @return array<int, array{value: string, label: string, organization_id: string}>
     */
    public function programOptions(): array
    {
        return StudyProgram::query()->orderBy('name')->get()
            ->map(fn (StudyProgram $p): array => ['value' => (string) $p->id, 'label' => "{$p->code} — {$p->name}", 'organization_id' => (string) $p->organization_id])->values()->all();
    }

    public function create(array $data, User $actor): Model
    {
        return parent::create($this->normalize($data), $actor);
    }

    public function update(int $id, array $data, User $actor): Model
    {
        return parent::update($id, $this->normalize($data), $actor);
    }

    protected function guardSave(array $data, ?Model $record): void
    {
        $branch = Branch::query()->findOrFail((int) $data['branch_id']);
        throw_if($branch->organization_id !== $data['organization_id'], ValidationException::withMessages(['branch_id' => 'Cabang bukan bagian dari organisasi program studi ini.']));
        $this->scopeGuard->check($data['organization_id'], $branch->id, 'branch_id');

        $exists = Cohort::query()->where('study_program_id', $data['study_program_id'])->where('cohort_year', $data['cohort_year'])->where('branch_id', $branch->id)
            ->when($record !== null, fn ($q) => $q->whereKeyNot($record->getKey()))->exists();
        throw_if($exists, ValidationException::withMessages(['cohort_year' => 'Rombongan untuk program studi, angkatan, dan cabang ini sudah ada.']));
    }

    /** @param  Cohort  $record */
    protected function guardDelete(Model $record): void
    {
        throw_if(
            ClassRoom::query()->where('cohort_id', $record->getKey())->exists(),
            ValidationException::withMessages(['record' => 'Rombongan sudah memiliki class dan tidak dapat dihapus.']),
        );
    }

    /** @param  Cohort  $record */
    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'name' => $record->name,
            'study_program_id' => (string) $record->study_program_id,
            'program_label' => $record->studyProgram->name,
            'cohort_year' => (string) $record->cohort_year,
            'branch_id' => (string) $record->branch_id,
            'branch_name' => $record->branch->name,
            'members' => $record->memberProfiles()->count(),
        ];
    }

    /**
     * Organisasi diturunkan dari program studi; nama bawaan = "{program} {angkatan} — {cabang}".
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $program = StudyProgram::query()->findOrFail((int) $data['study_program_id']);
        $data['organization_id'] = $program->organization_id;
        if (blank($data['name'] ?? null)) {
            $data['name'] = "{$program->name} {$data['cohort_year']} — ".Branch::query()->findOrFail((int) $data['branch_id'])->name;
        }

        return $data;
    }
}
