<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Services;

use App\Models\User;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Database\Eloquent\Builder;

/**
 * Siapa yang boleh menjadi peserta sebuah class: mahasiswa aktif (berperan student) yang profilnya berada pada organisasi
 * class itu — dan cabang yang sama bila class bercabang.
 * Profil tetap melewati global scope cakupan, sehingga daftar tidak membocorkan orang di luar cakupan pemanggil.
 */
final class ParticipantEligibility
{
    /** @return Builder<User> */
    public function query(ClassRoom $class): Builder
    {
        $profile = StudentProfile::query()->select('user_id')
            ->where('organization_id', $class->organization_id)
            ->when($class->branch_id !== null, fn (Builder $q) => $q->where('branch_id', $class->branch_id));

        return User::role(BuiltInRole::Student->value)
            ->where('users.is_active', true)
            ->whereIn('users.id', $profile);
    }

    public function allows(ClassRoom $class, User $user): bool
    {
        return $this->query($class)->whereKey($user->getKey())->exists();
    }

    /**
     * Pencarian untuk dropdown peserta. Yang sudah punya enrollment non-final di class ini tetap dapat dipilih
     * (service melewatinya), tetapi diberi tanda agar jelas.
     *
     * @return array{data: array<int, array{value: string, label: string}>, has_more: bool}
     */
    public function search(ClassRoom $class, string $term, int $limit = 20): array
    {
        $users = $this->query($class)
            ->when($term !== '', fn (Builder $q) => $q->where(
                fn (Builder $w) => $w->where('users.name', 'like', "%{$term}%")->orWhere('users.email', 'like', "%{$term}%"),
            ))
            ->orderBy('users.name')
            ->limit($limit + 1)
            ->get(['users.id', 'users.name', 'users.email']);

        return [
            'data' => $users->take($limit)
                ->map(fn (User $u): array => ['value' => (string) $u->id, 'label' => "{$u->name} ({$u->email})"])
                ->values()->all(),
            'has_more' => $users->count() > $limit,
        ];
    }
}
