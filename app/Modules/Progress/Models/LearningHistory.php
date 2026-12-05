<?php

declare(strict_types=1);

namespace App\Modules\Progress\Models;

use App\Core\Scope\HasAccessScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Satu kejadian belajar. Ditulis hanya oleh ProgressService (hanya ditambah).
 *
 * @property int $id
 * @property int $user_id
 * @property int $class_id
 * @property string $event
 * @property string|null $subject_type
 * @property Carbon $created_at
 * @property int|null $subject_id
 */
class LearningHistory extends Model
{
    use HasAccessScope;

    public const UPDATED_AT = null;

    public const MATERIAL_COMPLETED = 'material_completed';

    public const QUIZ_SUBMITTED = 'quiz_submitted';

    public const ASSIGNMENT_SUBMITTED = 'assignment_submitted';

    public const COURSE_COMPLETED = 'course_completed';
}
