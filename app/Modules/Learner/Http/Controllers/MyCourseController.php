<?php

declare(strict_types=1);

namespace App\Modules\Learner\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Learner\Services\CoursePlayerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class MyCourseController extends Controller
{
    public function __construct(
        private readonly CoursePlayerService $player,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Learner/Index', ['courses' => $this->player->myCourses($request->user())]);
    }
}
