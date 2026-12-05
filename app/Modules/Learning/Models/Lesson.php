<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $course_module_id
 * @property string $title
 * @property int $position
 * @property bool $is_published
 */
#[Fillable(['title'])]
class Lesson extends Model
{
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** @return BelongsTo<CourseModule, $this> */
    public function courseModule(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class);
    }

    /** @return HasMany<LearningMaterial, $this> */
    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class)->orderBy('position');
    }
}
