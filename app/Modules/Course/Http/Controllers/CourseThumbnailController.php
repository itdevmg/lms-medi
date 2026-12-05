<?php

declare(strict_types=1);

namespace App\Modules\Course\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Course\Services\CourseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Thumbnail ada di disk privat dan hanya dilayani lewat rute ber-auth: course Published untuk pengguna
 * login, selain itu hanya pemegang `course.view` (Super Admin lolos lewat Gate::before).
 */
final class CourseThumbnailController extends Controller
{
    public function __construct(
        private readonly CourseService $courses,
    ) {}

    public function __invoke(Request $request, int $id): StreamedResponse
    {
        $course = $this->courses->find($id);

        abort_unless($course->isPublished() || $request->user()?->can('course.view') === true, 403);
        abort_unless($course->thumbnail_path !== null && Storage::disk((string) config('learning.disk'))->exists($course->thumbnail_path), 404);

        return Storage::disk((string) config('learning.disk'))->response(
            $course->thumbnail_path,
            null,
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=300'],
        );
    }
}
