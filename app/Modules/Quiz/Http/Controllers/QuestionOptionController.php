<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Quiz\Services\QuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Pencarian soal bank (course class terpilih) untuk dipasang di quiz; hanya untuk pengelola class itu. */
final class QuestionOptionController extends Controller
{
    public function __construct(
        private readonly QuizService $quizzes,
        private readonly ClassRoomService $classes,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $class = $this->classes->find($request->integer('class_id'));
        Gate::authorize('manage', $class);

        return response()->json($this->quizzes->questionOptions($class, trim($request->string('q')->value())));
    }
}
