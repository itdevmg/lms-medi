<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Models;

use App\Core\Scope\HasAccessScope;
use App\Models\User;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Seluruh atribut ditetapkan sistem lewat EnrollmentService (tidak ada input massal), sehingga tidak ada Fillable.
 * Enrollment tidak pernah dihapus: keluar/selesai adalah perubahan status yang tercatat di riwayat.
 *
 * @property int $id
 * @property int $user_id
 * @property int $class_id
 * @property EnrollmentStatus $status
 * @property Carbon|null $enrolled_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $access_expires_at
 * @property int|null $enrolled_by
 */
class Enrollment extends Model
{
    use HasAccessScope;
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => EnrollmentStatus::class, 'enrolled_at' => 'datetime', 'completed_at' => 'datetime', 'access_expires_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<ClassRoom, $this> */
    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    /** @return HasMany<EnrollmentStatusHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(EnrollmentStatusHistory::class);
    }

    /**
     * Masa akses: enrollment yang batasnya (`access_expires_at`) sudah lewat disembunyikan dari peserta (data tetap ada).
     * Kosong = tanpa batas. Batas diisi saat mendaftar dan dapat diperpanjang admin.
     *
     * @param  Builder<Enrollment>  $query
     */
    public function scopeWithinAccessWindow(Builder $query): void
    {
        $query->where(fn (Builder $w) => $w->whereNull('access_expires_at')->orWhere('access_expires_at', '>', now()));
    }

    /**
     * Class akademik terkunci sampai tahun akademik semesternya dimulai (terlihat tetapi belum dapat dibuka);
     * terbuka otomatis saat tanggal mulai tahun akademik tiba.
     *
     * @param  Builder<Enrollment>  $query
     */
    public function scopeUnlocked(Builder $query): void
    {
        $query->whereDoesntHave('classRoom.semester.academicYear', fn (Builder $y) => $y->where('start_date', '>', today()));
    }

    public function grantsAccess(): bool
    {
        return $this->status->grantsAccess();
    }
}
