<?php

declare(strict_types=1);

namespace App\Modules\Assignment\Services;

use App\Core\Crud\CrudService;
use App\Core\Scope\ScopeGuard;
use App\Models\User;
use App\Modules\Assignment\Enums\LatePolicy;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Learning\Models\CourseModule;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<Assignment> */
final class AssignmentService extends CrudService
{
    protected const string LOG_NAME = 'assignment';

    protected const string ENTITY = 'assignment';

    protected const array SEARCHABLE = ['title'];

    protected const array SORTABLE = ['title', 'due_at', 'created_at'];

    protected const string DEFAULT_SORT = 'due_at';

    protected const array FILTERABLE = ['class_id', 'is_published'];

    protected const array WITH = ['classRoom:id,name,course_id,branch_id', 'classRoom.course:id,code,title'];

    public function __construct(
        ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
    ) {
        parent::__construct($audit);
    }

    protected function model(): string
    {
        return Assignment::class;
    }

    /**
     * Daftar untuk pengelola: admin class melihat seluruh class dalam cakupannya, pengampu hanya class yang diampunya.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginateFor(User $actor, array $filters): LengthAwarePaginator
    {
        return $this->paginate($filters, fn (Builder $query) => $actor->can('class.update') ? null : $query->whereIn(
            'class_id',
            ClassRoom::query()->whereHas('instructors', fn ($i) => $i->whereKey($actor->getKey()))->select('id'),
        ));
    }

    /** Akses ke satu tugas selalu melewati hak mengelola class-nya (Anti-IDOR untuk edit/ubah/hapus). */
    public function find(int $id): Model
    {
        $assignment = parent::find($id);
        Gate::authorize('manage', $assignment);

        return $assignment;
    }

    public function create(array $data, User $actor): Model
    {
        return parent::create($this->normalize($data, (int) $data['class_id']), $actor);
    }

    public function update(int $id, array $data, User $actor): Model
    {
        // Class tidak dapat dipindah setelah dibuat.
        $classId = $this->find($id)->class_id;

        return parent::update($id, $this->normalize($data, $classId), $actor);
    }

    protected function guardSave(array $data, ?Model $record): void
    {
        $class = ClassRoom::query()->findOrFail((int) $data['class_id']);
        Gate::authorize('manage', $class);
        $this->scopeGuard->check($class->organization_id, $class->branch_id, 'class_id');

        throw_if(
            $data['course_module_id'] !== null && ! CourseModule::query()->whereKey($data['course_module_id'])->where('course_id', $class->course_id)->exists(),
            ValidationException::withMessages(['course_module_id' => 'Modul harus bagian dari course class ini.']),
        );
        throw_if(
            $data['late_policy'] === LatePolicy::Penalty->value && blank($data['late_penalty_percent'] ?? null),
            ValidationException::withMessages(['late_penalty_percent' => 'Persentase penalti wajib diisi untuk kebijakan penalti.']),
        );
    }

    protected function creationAttributes(User $actor): array
    {
        return ['created_by' => $actor->getKey()];
    }

    /** @param  Assignment  $record */
    protected function present(Model $record): array
    {
        $class = $record->classRoom;

        return [
            'id' => $record->id,
            'class_id' => (string) $record->class_id,
            'class_label' => "{$class->course->code} — {$class->name}",
            'course_module_id' => $record->course_module_id === null ? '' : (string) $record->course_module_id,
            'title' => $record->title,
            'description' => $record->description ?? '',
            'due_at' => $record->due_at?->format('Y-m-d\TH:i') ?? '',
            'max_score' => (string) $record->max_score,
            'late_policy' => $record->late_policy->value,
            'late_policy_label' => $record->late_policy->label(),
            'late_penalty_percent' => $record->late_penalty_percent === null ? '' : (string) $record->late_penalty_percent,
            'allow_resubmit' => $record->allow_resubmit ? '1' : '0',
            'is_published' => $record->is_published ? '1' : '0',
        ];
    }

    /**
     * Organisasi/cabang diturunkan dari class (bukan input); penalti hanya berlaku untuk kebijakan penalti.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data, int $classId): array
    {
        $class = ClassRoom::query()->findOrFail($classId);

        $data['class_id'] = $classId;
        $data['organization_id'] = $class->organization_id;
        $data['branch_id'] = $class->branch_id;
        $data['course_module_id'] = blank($data['course_module_id'] ?? null) ? null : (int) $data['course_module_id'];
        $data['due_at'] = blank($data['due_at'] ?? null) ? null : $data['due_at'];
        $data['description'] = blank($data['description'] ?? null) ? null : $data['description'];
        $data['late_penalty_percent'] = $data['late_policy'] === LatePolicy::Penalty->value && filled($data['late_penalty_percent'] ?? null) ? (int) $data['late_penalty_percent'] : null;

        return $data;
    }
}
