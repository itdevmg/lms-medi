<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Services;

use App\Models\User;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gerbang akses belajar (query murni, CQS). Dua tingkat:
 * - MENGERJAKAN (tugas, quiz): enrollment AKTIF, dalam masa akses, class tidak terkunci.
 * - MEMBACA (materi, pemutar): aktif ATAU selesai, dalam masa akses, tidak terkunci — pindah semester tidak menutup akses lama.
 */
final class EnrollmentAccess
{
    /** Materi: peserta aktif/selesai pada class course ini. */
    public function hasActiveAccess(User $user, int $courseId): bool
    {
        return $this->readingQuery($user)->whereHas('classRoom', fn ($q) => $q->where('course_id', $courseId))->exists();
    }

    /** Pada class ini, apakah peserta boleh mengerjakan (kumpul tugas/quiz). */
    public function isActiveInClass(User $user, int $classId): bool
    {
        return $this->base($user)->where('class_id', $classId)->where('status', EnrollmentStatus::Active->value)->exists();
    }

    /** Pada class ini, apakah peserta boleh membaca materi (pemutar course). */
    public function canRead(User $user, int $classId): bool
    {
        return $this->readingQuery($user)->where('class_id', $classId)->exists();
    }

    /**
     * ID class pada course ini yang boleh dibaca peserta (menentukan materi lokal yang terlihat).
     *
     * @return list<int>
     */
    public function activeClassIds(User $user, int $courseId): array
    {
        return array_values(array_map(fn ($id): int => (int) $id, $this->readingQuery($user)->whereHas('classRoom', fn ($q) => $q->where('course_id', $courseId))->pluck('class_id')->all()));
    }

    /**
     * ID class tempat peserta boleh mengerjakan tugas/quiz.
     *
     * @return array<int, mixed>
     */
    public function workableClassIds(User $user): array
    {
        return $this->base($user)->where('status', EnrollmentStatus::Active->value)->pluck('class_id')->all();
    }

    /** @return Builder<Enrollment> */
    private function readingQuery(User $user)
    {
        return $this->base($user)->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::Completed->value]);
    }

    /** @return Builder<Enrollment> */
    private function base(User $user)
    {
        return Enrollment::query()->where('user_id', $user->getKey())->withinAccessWindow()->unlocked();
    }
}
