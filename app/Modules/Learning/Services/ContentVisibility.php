<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Course\Models\Course;
use App\Modules\Enrollment\Services\EnrollmentAccess;

/**
 * Class mana saja yang materi lokalnya boleh dilihat pengguna pada course ini. Materi inti (tanpa class) selalu terlihat.
 * Pemegang `learning.manage_all` (termasuk Super Admin) melihat semua; pengampu hanya class yang diampunya.
 * Peserta hanya melihat materi lokal dari class tempat enrollment-nya AKTIF.
 */
final class ContentVisibility
{
    public function __construct(
        private readonly ClassRoomService $classes,
        private readonly EnrollmentAccess $enrollments,
    ) {}

    /**
     * @return list<int>|null null = semua class
     */
    public function classIdsFor(User $user, Course $course): ?array
    {
        if ($user->can('learning.manage_all')) {
            return null;
        }

        return array_values(array_unique([
            ...$this->classes->taughtClassIds($user, $course->getKey()),
            ...$this->enrollments->activeClassIds($user, $course->getKey()),
        ]));
    }

    /**
     * Class tempat pengguna dapat menambah/mengelola materi lokal (untuk dropdown).
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function manageableClassOptions(User $user, Course $course): array
    {
        if (! $user->can('learning.manage')) {
            return [];
        }

        return $this->classes->classOptions($course->getKey(), $this->classIdsFor($user, $course));
    }
}
