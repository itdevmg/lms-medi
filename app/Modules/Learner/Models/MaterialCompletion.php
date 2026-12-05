<?php

declare(strict_types=1);

namespace App\Modules\Learner\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Materi yang sudah selesai dipelajari seorang peserta. Ditulis hanya oleh CoursePlayerService (idempoten).
 *
 * @property int $user_id
 * @property int $material_id
 */
class MaterialCompletion extends Model {}
