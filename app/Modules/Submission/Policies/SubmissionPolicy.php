<?php

declare(strict_types=1);

namespace App\Modules\Submission\Policies;

use App\Models\User;
use App\Modules\Submission\Models\AssignmentSubmission;
use Illuminate\Support\Facades\Gate;

/** Pengumpulan hanya terbaca oleh pemiliknya dan pengelola class tugas itu (tidak oleh peserta lain). */
final class SubmissionPolicy
{
    public function view(User $actor, AssignmentSubmission $submission): bool
    {
        return $submission->user_id === $actor->getKey()
            || Gate::forUser($actor)->allows('manage', $submission->assignment);
    }
}
