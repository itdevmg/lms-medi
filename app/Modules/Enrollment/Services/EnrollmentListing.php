<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Services;

use App\Models\User;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Models\Enrollment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** Query murni (CQS) daftar enrollment. Batas kepemilikan ada di query, bukan di frontend. */
final class EnrollmentListing
{
    private const SORTABLE = ['created_at', 'enrolled_at', 'status'];

    /**
     * Daftar untuk pengelola: admin class melihat seluruh class dalam cakupannya, pengampu hanya class yang diampunya.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(User $actor, array $filters): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $sort = in_array($filters['sort'] ?? null, self::SORTABLE, true) ? $filters['sort'] : 'created_at';
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) ($filters['per_page'] ?? 10), 5), 100);

        return Enrollment::query()
            ->with(['user:id,name,email', 'classRoom:id,name,course_id,branch_id', 'classRoom.course:id,code,title', 'classRoom.branch:id,name'])
            ->when(! $actor->can('class.update'), fn (Builder $q) => $q->whereIn('class_id', $this->taughtClassIds($actor)))
            ->when(($filters['class_id'] ?? '') !== '', fn (Builder $q) => $q->where('class_id', (int) $filters['class_id']))
            ->when(($filters['status'] ?? '') !== '', fn (Builder $q) => $q->where('status', (string) $filters['status']))
            ->when($search !== '', fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Enrollment $e): array => $this->present($e));
    }

    /**
     * Kelas milik peserta sendiri (halaman My Courses).
     *
     * @return array<int, array<string, mixed>>
     */
    public function mine(User $user): array
    {
        return Enrollment::query()
            ->where('user_id', $user->getKey())
            ->withinAccessWindow() // lewat masa akses → disembunyikan
            ->with(['classRoom:id,name,course_id,branch_id,semester_id', 'classRoom.course:id,code,title,description', 'classRoom.branch:id,name', 'classRoom.semester:id,academic_year_id', 'classRoom.semester.academicYear:id,start_date'])
            ->orderByRaw("case status when 'active' then 0 when 'pending' then 1 when 'suspended' then 2 else 3 end")
            ->latest('id')
            ->get()
            ->map(fn (Enrollment $e): array => [
                'id' => $e->id,
                'status' => $e->status->value,
                'status_label' => $e->status->label(),
                'can_open' => $e->status->grantsReading() && ! $this->locked($e),
                'locked' => $this->locked($e),
                'opens_on' => $this->locked($e) ? $e->classRoom->semester?->academicYear?->start_date->toDateString() : null,
                'class_id' => $e->class_id,
                'class_name' => $e->classRoom->name,
                'branch_name' => $e->classRoom->branch?->name,
                'course_id' => $e->classRoom->course_id,
                'course_title' => $e->classRoom->course->title,
                'course_description' => $e->classRoom->course->description ?? '',
            ])
            ->all();
    }

    /** Class akademik terkunci sampai tahun akademiknya dimulai. */
    private function locked(Enrollment $e): bool
    {
        $start = $e->classRoom->semester?->academicYear?->start_date;

        return $start !== null && $start->isFuture();
    }

    /** @return list<int> */
    private function taughtClassIds(User $actor): array
    {
        return array_values(array_map(
            fn ($id): int => (int) $id,
            ClassRoom::query()->whereHas('instructors', fn (Builder $q) => $q->whereKey($actor->getKey()))->pluck('id')->all(),
        ));
    }

    /** @return array<string, mixed> */
    private function present(Enrollment $e): array
    {
        return [
            'id' => $e->id,
            'user_name' => $e->user->name,
            'user_email' => $e->user->email,
            'class_id' => (string) $e->class_id,
            'class_label' => "{$e->classRoom->course->code} — {$e->classRoom->name}",
            'branch_name' => $e->classRoom->branch?->name,
            'status' => $e->status->value,
            'status_label' => $e->status->label(),
            'next_statuses' => array_map(fn ($s): array => ['value' => $s->value, 'label' => $s->label()], $e->status->transitions()),
            'enrolled_at' => $e->enrolled_at?->toDateString() ?? '',
            'access_until' => $e->access_expires_at?->toDateString() ?? '',
        ];
    }
}
