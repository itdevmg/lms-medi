<?php

declare(strict_types=1);

namespace App\Core\Scope;

use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Menandai model sebagai data ber-cakupan (kolom `organization_id` dan `branch_id`). Setiap query otomatis
 * disaring menurut cakupan pengguna login; perubahan data memperbarui cache cakupan.
 *
 * @property int|null $organization_id
 * @property int|null $branch_id
 */
trait HasAccessScope
{
    public static function bootHasAccessScope(): void
    {
        static::addGlobalScope(new AccessScopeGlobal);

        static::saved(fn () => app(ScopeContext::class)->flush());
        static::deleted(fn () => app(ScopeContext::class)->flush());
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
