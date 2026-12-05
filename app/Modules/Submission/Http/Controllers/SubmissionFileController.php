<?php

declare(strict_types=1);

namespace App\Modules\Submission\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Submission\Models\AssignmentSubmission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Berkas pengumpulan hanya dilayani kepada pemilik dan pengelola class; selalu diunduh (tidak dirender di peramban). */
final class SubmissionFileController extends Controller
{
    public function __invoke(int $id): StreamedResponse
    {
        $submission = AssignmentSubmission::query()->with('assignment.classRoom')->findOrFail($id);
        Gate::authorize('view', $submission);

        abort_unless($submission->hasFile() && Storage::disk((string) $submission->disk)->exists((string) $submission->path), 404);

        return Storage::disk((string) $submission->disk)->download(
            (string) $submission->path,
            $submission->original_name,
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'],
        );
    }
}
