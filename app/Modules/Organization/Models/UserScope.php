<?php

declare(strict_types=1);

namespace App\Modules\Organization\Models;

use App\Core\Scope\ScopeContext;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cakupan data pengguna: organisasi dan (opsional) cabang. Cabang null = seluruh cabang pada organisasi itu.
 * Dihapus fisik saat dilepas (penugasan, bukan data historis); setiap perubahan tercatat di audit.
 *
 * @property int $id
 * @property int $user_id
 * @property int $organization_id
 * @property int|null $branch_id
 */
#[Fillable(['user_id', 'organization_id', 'branch_id'])]
class UserScope extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => app(ScopeContext::class)->flush());
        static::deleted(fn () => app(ScopeContext::class)->flush());
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
