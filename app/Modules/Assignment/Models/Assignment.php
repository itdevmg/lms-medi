<?php

declare(strict_types=1);

namespace App\Modules\Assignment\Models;

use App\Core\Scope\HasAccessScope;
use App\Modules\Assignment\Enums\LatePolicy;
use App\Modules\ClassRoom\Models\ClassRoom;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Organisasi/cabang diturunkan dari class; pembuat ditetapkan sistem.
 *
 * @property int $id
 * @property int $class_id
 * @property int|null $course_module_id
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $due_at
 * @property int $max_score
 * @property LatePolicy $late_policy
 * @property int|null $late_penalty_percent
 * @property bool $allow_resubmit
 * @property bool $is_published
 */
#[Fillable(['class_id', 'course_module_id', 'title', 'description', 'due_at', 'max_score', 'late_policy', 'late_penalty_percent', 'allow_resubmit', 'is_published', 'organization_id', 'branch_id'])]
class Assignment extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'late_policy' => LatePolicy::class, 'allow_resubmit' => 'boolean', 'is_published' => 'boolean'];
    }

    /** @return BelongsTo<ClassRoom, $this> */
    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && now()->greaterThan($this->due_at);
    }
}
