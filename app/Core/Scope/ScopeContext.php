<?php

declare(strict_types=1);

namespace App\Core\Scope;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung cakupan data pengguna: baris `user_scopes` + organisasi/cabang dari profil mahasiswa/dosen miliknya.
 * Super Admin dan pemegang `organization.cross_branch` adalah peran pusat. Hasil disimpan per pengguna selama
 * request; perubahan cakupan/profil memanggil `flush()`.
 *
 * Pada konteks tanpa pengguna login (konsol, seeder, job) tidak ada pembatasan — itu konteks sistem.
 */
final class ScopeContext
{
    /** @var array<int, AccessScope> */
    private array $cache = [];

    public function forAuthenticated(): ?AccessScope
    {
        $user = Auth::user();

        return $user instanceof User ? $this->for($user) : null;
    }

    public function for(User $user): AccessScope
    {
        return $this->cache[$user->getKey()] ??= new AccessScope($this->isCentral($user), $this->pairsOf($user));
    }

    public function flush(): void
    {
        $this->cache = [];
    }

    private function isCentral(User $user): bool
    {
        return $user->hasRole('super_admin') || $user->can('organization.cross_branch');
    }

    /**
     * @return list<array{0: int, 1: int|null}>
     */
    private function pairsOf(User $user): array
    {
        // Query langsung (bukan Eloquent) agar tidak memicu global scope profil yang bergantung pada hasil ini.
        $rows = DB::table('user_scopes')->where('user_id', $user->getKey())->get(['organization_id', 'branch_id'])
            ->merge(DB::table('student_profiles')->where('user_id', $user->getKey())->whereNull('deleted_at')->whereNotNull('organization_id')->get(['organization_id', 'branch_id']))
            ->merge(DB::table('instructor_profiles')->where('user_id', $user->getKey())->whereNull('deleted_at')->whereNotNull('organization_id')->get(['organization_id', 'branch_id']));

        $pairs = [];
        foreach ($rows as $row) {
            $pairs[] = [(int) $row->organization_id, $row->branch_id === null ? null : (int) $row->branch_id];
        }

        return $pairs;
    }
}
