<?php

declare(strict_types=1);

namespace App\Modules\Grading\Models;

use App\Core\Scope\HasAccessScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Komponen nilai satu class. Dibuat/diubah hanya oleh GradebookService/GradeRecorder (tanpa input massal).
 *
 * @property int $id
 * @property int $class_id
 * @property string $source_type
 * @property int $source_id
 * @property string $name
 * @property string $weight
 * @property string $max_score
 * @property Carbon|null $published_at
 */
class GradeItem extends Model
{
    use HasAccessScope;

    public const SOURCE_ASSIGNMENT = 'assignment';

    public const SOURCE_QUIZ = 'quiz';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** @return HasMany<Grade, $this> */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}
