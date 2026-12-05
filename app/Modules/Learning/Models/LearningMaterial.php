<?php

declare(strict_types=1);

namespace App\Modules\Learning\Models;

use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Learning\Enums\MaterialType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Metadata materi; berkas fisik ada di disk privat (`disk` + `path`, nama acak), nama asli hanya metadata.
 *
 * @property int $id
 * @property int $lesson_id
 * @property int|null $class_id null = materi inti course; terisi = materi lokal milik satu class
 * @property MaterialType $type
 * @property string $title
 * @property string|null $body
 * @property string|null $url
 * @property string|null $disk
 * @property string|null $path
 * @property string|null $original_name
 * @property string|null $mime_type
 * @property int|null $size_bytes
 * @property int $position
 * @property bool $is_published
 */
#[Fillable(['type', 'title', 'body', 'url'])]
class LearningMaterial extends Model
{
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => MaterialType::class, 'is_published' => 'boolean'];
    }

    /** @return BelongsTo<ClassRoom, $this> */
    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function isLocal(): bool
    {
        return $this->class_id !== null;
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function hasFile(): bool
    {
        return $this->path !== null;
    }
}
