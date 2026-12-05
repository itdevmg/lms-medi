<?php

declare(strict_types=1);

namespace App\Modules\Course\Models;

use App\Core\Scope\HasAccessScope;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Enums\CourseStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Status dan pembuat ditetapkan sistem (bukan dari input), sehingga tidak ada di Fillable.
 *
 * @property int $id
 * @property string $code
 * @property string $title
 * @property string|null $description
 * @property string|null $objectives
 * @property int|null $category_id
 * @property CourseContext $context
 * @property CourseStatus $status
 * @property int|null $created_by
 * @property string|null $thumbnail_path
 * @property bool $is_template
 */
#[Fillable(['code', 'title', 'description', 'objectives', 'category_id', 'context', 'organization_id', 'branch_id', 'is_template'])]
class Course extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['context' => CourseContext::class, 'status' => CourseStatus::class, 'is_template' => 'boolean'];
    }

    /** @return BelongsTo<CourseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'category_id');
    }

    public function isPublished(): bool
    {
        return $this->status === CourseStatus::Published;
    }
}
