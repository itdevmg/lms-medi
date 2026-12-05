<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom\Policies;

use App\Models\User;
use App\Modules\ClassRoom\Models\ClassRoom;

/**
 * Instructor hanya melihat class yang ditugaskan kepadanya, kecuali memegang `class.manage_all`.
 * Super Admin lolos lewat Gate::before.
 */
final class ClassRoomPolicy
{
    /**
     * Mengelola isi class (peserta, tugas, quiz): admin class (`class.update`, dibatasi cakupan) atau pengampu class itu.
     * Satu sumber kebenaran bagi modul Enrollment, Assignment, dan Quiz.
     */
    public function manage(User $actor, ClassRoom $class): bool
    {
        return $actor->can('class.update')
            || $class->instructors()->whereKey($actor->getKey())->exists();
    }

    public function view(User $actor, ClassRoom $class): bool
    {
        return $actor->can('class.manage_all')
            || $class->instructors()->whereKey($actor->getKey())->exists();
    }
}
