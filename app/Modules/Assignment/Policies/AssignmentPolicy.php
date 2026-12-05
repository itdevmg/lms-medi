<?php

declare(strict_types=1);

namespace App\Modules\Assignment\Policies;

use App\Models\User;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Enrollment\Services\EnrollmentAccess;
use Illuminate\Support\Facades\Gate;

/**
 * - manage: pengelola class tugas itu (admin class atau pengampu).
 * - view/submit: peserta dengan enrollment AKTIF pada class itu, hanya untuk tugas yang sudah diterbitkan.
 * Super Admin lolos lewat Gate::before.
 */
final class AssignmentPolicy
{
    public function __construct(
        private readonly EnrollmentAccess $enrollments,
    ) {}

    public function manage(User $actor, Assignment $assignment): bool
    {
        return Gate::forUser($actor)->allows('manage', $assignment->classRoom);
    }

    public function view(User $actor, Assignment $assignment): bool
    {
        return $this->manage($actor, $assignment) || $this->participates($actor, $assignment);
    }

    public function submit(User $actor, Assignment $assignment): bool
    {
        return $this->participates($actor, $assignment);
    }

    private function participates(User $actor, Assignment $assignment): bool
    {
        return $assignment->is_published && $this->enrollments->isActiveInClass($actor, $assignment->class_id);
    }
}
