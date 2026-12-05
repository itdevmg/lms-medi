<?php

declare(strict_types=1);

namespace App\Modules\Submission\Models;

use App\Core\Scope\HasAccessScope;
use App\Models\User;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Submission\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Seluruh atribut ditetapkan sistem lewat SubmissionService (waktu kirim = waktu server). Tidak pernah diubah:
 * revisi dibuat sebagai versi baru.
 *
 * @property int $id
 * @property int $assignment_id
 * @property int $user_id
 * @property int $version
 * @property SubmissionStatus $status
 * @property Carbon $submitted_at
 * @property string|null $body
 * @property string|null $url
 * @property string|null $disk
 * @property string|null $path
 * @property string|null $original_name
 * @property bool $is_late
 * @property string|null $score
 * @property string|null $final_score
 * @property string|null $feedback
 * @property int|null $size_bytes
 */
class AssignmentSubmission extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => SubmissionStatus::class, 'submitted_at' => 'datetime', 'graded_at' => 'datetime', 'is_late' => 'boolean'];
    }

    /** @return BelongsTo<Assignment, $this> */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasFile(): bool
    {
        return $this->path !== null;
    }
}
