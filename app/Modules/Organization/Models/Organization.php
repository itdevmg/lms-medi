<?php

declare(strict_types=1);

namespace App\Modules\Organization\Models;

use App\Core\Scope\AccessScopeGlobal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 */
#[Fillable(['code', 'name'])]
class Organization extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::addGlobalScope(new AccessScopeGlobal('id', null));
    }

    /** @return HasMany<StudyProgram, $this> */
    public function studyPrograms(): HasMany
    {
        return $this->hasMany(StudyProgram::class);
    }
}
