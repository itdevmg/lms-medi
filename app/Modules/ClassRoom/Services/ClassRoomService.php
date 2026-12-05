<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom\Services;

use App\Core\Crud\CrudService;
use App\Core\Scope\ScopeGuard;
use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Models\Course;
use App\Modules\Learning\Models\CourseModule;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<ClassRoom> */
final class ClassRoomService extends CrudService
{
    protected const string LOG_NAME = 'class';

    protected const string ENTITY = 'class';

    protected const array SORTABLE = ['name', 'status', 'created_at'];

    protected const array FILTERABLE = ['course_id', 'semester_id', 'status', 'branch_id'];

    protected const array WITH = [
        'course:id,code,title,context',
        'semester:id,name,academic_year_id',
        'semester.academicYear:id,name',
        'instructors:id,name,email',
        'branch:id,name',
    ];

    public function __construct(
        ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
        private readonly InstructorOptionService $instructors,
    ) {
        parent::__construct($audit);
    }

    protected function model(): string
    {
        return ClassRoom::class;
    }

    /** @return array<string, mixed> */
    public function describe(ClassRoom $class): array
    {
        return $this->present($class);
    }

    protected function present(Model $record): array
    {
        $course = $record->course;
        $instructors = $record->instructors;

        return [
            'id' => $record->id,
            'course_id' => (string) $record->course_id,
            'course_label' => "{$course->code} — {$course->title}",
            'name' => $record->name,
            'branch_id' => $record->branch_id === null ? '' : (string) $record->branch_id,
            'branch_name' => $record->branch?->name,
            'semester_id' => $record->semester_id === null ? '' : (string) $record->semester_id,
            'period_label' => $record->semester !== null ? "{$record->semester->name} {$record->semester->academicYear->name}" : '-',
            'capacity' => $record->capacity === null ? '' : (string) $record->capacity,
            'status' => $record->status->value,
            'status_label' => $record->status->label(),
            'instructors' => $instructors->map(fn (User $u): array => ['value' => (string) $u->id, 'label' => "{$u->name} ({$u->email})"])->values()->all(),
            'instructor_names' => $instructors->pluck('name')->implode(', '),
        ];
    }

    /**
     * Daftar class yang ditugaskan kepada satu instructor (batas kepemilikan di query, bukan di frontend).
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginateAssigned(User $instructor, array $filters): LengthAwarePaginator
    {
        return $this->paginate($filters, fn ($query) => $query->whereHas(
            'instructors',
            fn ($instructors) => $instructors->whereKey($instructor->getKey()),
        ));
    }

    /**
     * Class yang dapat dikelola pengguna (untuk dropdown): admin class melihat seluruh class dalam cakupannya,
     * pengampu hanya class yang diampunya.
     *
     * @return array<int, array{value: string, course_id: string, label: string}>
     */
    public function manageableOptions(User $actor): array
    {
        return ClassRoom::query()
            ->with(['course:id,code,title', 'branch:id,name'])
            ->when(! $actor->can('class.update'), fn ($q) => $q->whereHas('instructors', fn ($i) => $i->whereKey($actor->getKey())))
            ->orderBy('name')
            ->get(['id', 'name', 'course_id', 'branch_id'])
            ->map(fn (ClassRoom $c): array => [
                'value' => (string) $c->id,
                'course_id' => (string) $c->course_id,
                'label' => "{$c->course->code} — {$c->name}".($c->branch !== null ? " ({$c->branch->name})" : ''),
            ])
            ->all();
    }

    /**
     * Course yang dapat dikelola pengguna lewat class-nya (untuk dropdown bank soal): admin class melihat seluruh
     * class dalam cakupannya, pengampu hanya course dari class yang diampunya.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function manageableCourseOptions(User $actor): array
    {
        return Course::query()
            ->whereIn('id', ClassRoom::query()
                ->when(! $actor->can('class.update'), fn ($q) => $q->whereHas('instructors', fn ($i) => $i->whereKey($actor->getKey())))
                ->select('course_id'))
            ->orderBy('code')
            ->get(['id', 'code', 'title'])
            ->map(fn (Course $c): array => ['value' => (string) $c->id, 'label' => "{$c->code} — {$c->title}"])
            ->all();
    }

    /**
     * Modul (Week) pada course class yang dapat dikelola pengguna, untuk menempatkan tugas/quiz penutup week.
     *
     * @return array<int, array{value: string, course_id: string, label: string}>
     */
    public function manageableModuleOptions(User $actor): array
    {
        return CourseModule::query()
            ->whereIn('course_id', ClassRoom::query()
                ->when(! $actor->can('class.update'), fn ($q) => $q->whereHas('instructors', fn ($i) => $i->whereKey($actor->getKey())))
                ->select('course_id'))
            ->orderBy('course_id')->orderBy('position')
            ->get(['id', 'course_id', 'title', 'position'])
            ->map(fn ($m): array => ['value' => (string) $m->id, 'course_id' => (string) $m->course_id, 'label' => "Week {$m->position} — {$m->title}"])
            ->all();
    }

    /** Class ini milik course tersebut (dalam cakupan pengguna login). */
    public function belongsToCourse(int $classId, int $courseId): bool
    {
        return ClassRoom::query()->whereKey($classId)->where('course_id', $courseId)->exists();
    }

    /** Apakah $user mengampu class ini, dan class ini milik course tersebut. */
    public function isInstructorOfClass(User $user, int $classId, int $courseId): bool
    {
        return ClassRoom::query()
            ->whereKey($classId)
            ->where('course_id', $courseId)
            ->whereHas('instructors', fn ($instructors) => $instructors->whereKey($user->getKey()))
            ->exists();
    }

    /**
     * ID class pada course ini yang diampu $user.
     *
     * @return list<int>
     */
    public function taughtClassIds(User $user, int $courseId): array
    {
        $ids = ClassRoom::query()
            ->where('course_id', $courseId)
            ->whereHas('instructors', fn ($instructors) => $instructors->whereKey($user->getKey()))
            ->pluck('id')
            ->all();

        return array_values(array_map(fn ($id): int => (int) $id, $ids));
    }

    /**
     * Pilihan class pada course ini (null = semua class dalam cakupan pengguna).
     *
     * @param  list<int>|null  $classIds
     * @return array<int, array{value: string, label: string}>
     */
    public function classOptions(int $courseId, ?array $classIds): array
    {
        return ClassRoom::query()
            ->where('course_id', $courseId)
            ->when($classIds !== null, fn ($q) => $q->whereIn('id', $classIds))
            ->with('branch:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'branch_id'])
            ->map(fn (ClassRoom $c): array => ['value' => (string) $c->id, 'label' => $c->branch !== null ? "{$c->name} — {$c->branch->name}" : $c->name])
            ->values()
            ->all();
    }

    /** Apakah $user mengampu setidaknya satu class dari course ini. */
    public function isInstructorOfCourse(User $user, int $courseId): bool
    {
        return ClassRoom::query()
            ->where('course_id', $courseId)
            ->whereHas('instructors', fn ($instructors) => $instructors->whereKey($user->getKey()))
            ->exists();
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
     * Class hanya untuk course Published, wajib semester dan cabang (periode mengikuti semester).
     * Penugasan hanya untuk instructor aktif.
     */
    protected function guardSave(array $data, ?Model $record): void
    {
        $course = Course::query()->findOrFail((int) $data['course_id']);
        throw_if($course->organization_id === null, ValidationException::withMessages(['course_id' => 'Course belum memiliki organisasi.']));

        $courseChanged = $record === null || $record->course_id !== $course->id;
        throw_if($courseChanged && ! $course->isPublished(), ValidationException::withMessages(['course_id' => 'Class hanya dapat dibuat untuk course yang sudah Published.']));

        $this->guardPeriod($data);
        // Course milik satu cabang hanya dipakai kelas cabang itu; template/course pusat (tanpa cabang) dipakai semua cabang organisasinya.
        $branch = $data['branch_id'] === null ? null : (int) $data['branch_id'];
        throw_if($course->branch_id !== null && $course->branch_id !== $branch, ValidationException::withMessages(['branch_id' => 'Course ini milik cabang lain; gunakan course pusat atau course cabang yang sama.']));
        $this->scopeGuard->check($course->organization_id, $data['branch_id']);

        $valid = $this->instructors->eligible()->whereKey($data['instructor_ids'])->count();
        throw_unless($valid === count($data['instructor_ids']), ValidationException::withMessages(['instructor_ids' => 'Semua yang ditugaskan harus instructor aktif dalam cakupan Anda.']));
    }

    /**
     * Class mengikuti periode semester dan wajib bercabang (sistem khusus kampus).
     *
     * @param  array<string, mixed>  $data
     */
    private function guardPeriod(array $data): void
    {
        throw_if(blank($data['semester_id'] ?? null), ValidationException::withMessages(['semester_id' => 'Class wajib memilih semester.']));
        throw_if(blank($data['branch_id'] ?? null), ValidationException::withMessages(['branch_id' => 'Class wajib memilih cabang.']));
    }

    protected function afterSave(Model $record, array $data): void
    {
        $record->instructors()->sync($data['instructor_ids']);
        $record->load('instructors:id,name,email');
    }

    /** @param  ClassRoom  $record */
    protected function snapshot(Model $record): array
    {
        return parent::snapshot($record) + [
            'instructor_ids' => $record->instructors->pluck('id')->sort()->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        foreach (['semester_id', 'capacity', 'branch_id'] as $key) {
            $data[$key] = blank($data[$key] ?? null) ? null : $data[$key];
        }
        // Organisasi diturunkan dari course (tidak pernah dari input).
        $data['organization_id'] = Course::query()->findOrFail((int) $data['course_id'])->organization_id;
        $data['instructor_ids'] = array_values(array_unique(array_map('intval', $data['instructor_ids'] ?? [])));

        return $data;
    }
}
