<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Policies;

use App\Models\User;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Models\Enrollment;
use Illuminate\Support\Facades\Gate;

/**
 * Mengelola peserta sebuah class: admin class (`class.update`, dibatasi cakupan) atau pengampu class itu.
 * Peserta hanya melihat enrollment miliknya sendiri. Super Admin lolos lewat Gate::before.
 */
final class EnrollmentPolicy
{
    public function manageClass(User $actor, ClassRoom $class): bool
    {
        return Gate::forUser($actor)->allows('manage', $class);
    }

    public function update(User $actor, Enrollment $enrollment): bool
    {
        return $this->manageClass($actor, $enrollment->classRoom);
    }

    public function view(User $actor, Enrollment $enrollment): bool
    {
        return $enrollment->user_id === $actor->getKey() || $this->update($actor, $enrollment);
    }
}
