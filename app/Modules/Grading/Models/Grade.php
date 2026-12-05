<?php

declare(strict_types=1);

namespace App\Modules\Grading\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Nilai satu peserta pada satu komponen. Ditulis hanya oleh GradeRecorder (dengan riwayat).
 *
 * @property int $id
 * @property int $grade_item_id
 * @property int $user_id
 * @property string $score
 * @property string|null $feedback
 */
class Grade extends Model
{
    /** @return BelongsTo<GradeItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(GradeItem::class, 'grade_item_id');
    }

    /** @return HasMany<GradeHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(GradeHistory::class);
    }
}
