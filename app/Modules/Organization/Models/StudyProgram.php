<?php

declare(strict_types=1);

namespace App\Modules\Organization\Models;

use App\Core\Scope\AccessScopeGlobal;
use App\Modules\Organization\Enums\Degree;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $code
 * @property string $name
 * @property Degree $degree
 */
#[Fillable(['organization_id', 'code', 'name', 'degree'])]
class StudyProgram extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        // Program studi milik satu organisasi; dilihat sesuai cakupan pengguna.
        static::addGlobalScope(new AccessScopeGlobal('organization_id', null));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['degree' => Degree::class];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<StudentProfile, $this> */
    public function studentProfiles(): HasMany
    {
        return $this->hasMany(StudentProfile::class);
    }
}
