<?php

declare(strict_types=1);

namespace App\Modules\Organization\Models;

use App\Core\Scope\AccessScopeGlobal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Cabang milik satu organisasi (mis. cabang Mediterranean Bali).
 *
 * @property int $id
 * @property int $organization_id
 * @property string $code
 * @property string $name
 */
#[Fillable(['organization_id', 'code', 'name'])]
class Branch extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::addGlobalScope(new AccessScopeGlobal('organization_id', 'id'));
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }
}
