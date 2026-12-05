<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Models;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat perubahan status (hanya ditambah, tidak pernah diubah/dihapus). Ditulis oleh EnrollmentService.
 *
 * @property int $enrollment_id
 * @property EnrollmentStatus|null $from_status
 * @property EnrollmentStatus $to_status
 */
#[Fillable(['from_status', 'to_status', 'changed_by', 'reason'])]
class EnrollmentStatusHistory extends Model
{
    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['from_status' => EnrollmentStatus::class, 'to_status' => EnrollmentStatus::class];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
