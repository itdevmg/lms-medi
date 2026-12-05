<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Policies;

use App\Models\User;
use App\Modules\Enrollment\Services\EnrollmentAccess;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Support\Facades\Gate;

/**
 * - manage: pengelola class quiz itu (admin class atau pengampu).
 * - take: peserta dengan enrollment AKTIF pada class itu, hanya untuk quiz yang sudah diterbitkan.
 * Super Admin lolos lewat Gate::before.
 */
final class QuizPolicy
{
    public function __construct(
        private readonly EnrollmentAccess $enrollments,
    ) {}

    public function manage(User $actor, Quiz $quiz): bool
    {
        return Gate::forUser($actor)->allows('manage', $quiz->classRoom);
    }

    public function take(User $actor, Quiz $quiz): bool
    {
        return $quiz->is_published && $this->enrollments->isActiveInClass($actor, $quiz->class_id);
    }
}
