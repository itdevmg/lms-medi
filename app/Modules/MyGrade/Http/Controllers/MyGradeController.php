<?php

declare(strict_types=1);

namespace App\Modules\MyGrade\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Grading\Services\GradebookService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Nilai milik peserta sendiri; hanya komponen yang sudah diterbitkan pengajar. */
final class MyGradeController extends Controller
{
    public function __construct(
        private readonly GradebookService $gradebook,
    ) {}

    public function __invoke(Request $request): Response
    {
        return Inertia::render('MyGrade/Index', ['classes' => $this->gradebook->myGrades($request->user())]);
    }
}
