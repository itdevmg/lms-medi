<?php

declare(strict_types=1);

namespace App\Modules\Question\Policies;

use App\Models\User;
use App\Modules\Course\Models\Course;
use App\Modules\Question\Models\Question;
use Illuminate\Support\Facades\Gate;

/**
 * Mengelola satu soal: harus berhak mengelola konten course-nya (pengampu), dan pembuat soal itu atau pengelola
 * inti course (template pusat). Super Admin lolos lewat Gate::before.
 */
final class QuestionPolicy
{
    public function manage(User $actor, Question $question): bool
    {
        $gate = Gate::forUser($actor);
        // Muat course utuh: relasi yang dimuat daftar hanya memilih sebagian kolom (tanpa is_template).
        $course = Course::query()->findOrFail($question->course_id);

        return $gate->allows('manageContent', $course)
            && ($question->created_by === $actor->getKey() || $gate->allows('manageCore', $course));
    }
}
