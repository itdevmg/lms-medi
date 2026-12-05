<?php

declare(strict_types=1);

namespace App\Modules\Organization\Models;

use App\Core\Scope\HasAccessScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Profil dosen (NIP), dipisah dari tabel users. Dosen terikat ke ORGANISASI (bukan satu cabang), sehingga dapat
 * mengajar di beberapa cabang; `branch_id` dibiarkan kosong. Kolom `department_id` adalah sisa lama (tidak dipakai).
 *
 * @property int $id
 * @property int $user_id
 * @property string $employee_number
 * @property int $organization_id
 */
#[Fillable(['user_id', 'employee_number', 'organization_id', 'branch_id'])]
class InstructorProfile extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
