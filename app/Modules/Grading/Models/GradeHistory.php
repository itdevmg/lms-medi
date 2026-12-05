<?php

declare(strict_types=1);

namespace App\Modules\Grading\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat perubahan nilai (hanya ditambah). Ditulis oleh GradeRecorder.
 *
 * @property int $grade_id
 * @property string|null $old_score
 * @property string $new_score
 */
#[Fillable(['old_score', 'new_score', 'changed_by', 'reason'])]
class GradeHistory extends Model
{
    public const UPDATED_AT = null;
}
