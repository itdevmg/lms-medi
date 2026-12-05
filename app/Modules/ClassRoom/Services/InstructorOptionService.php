<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom\Services;

use App\Core\Scope\ScopeContext;
use App\Models\User;
use App\Modules\Organization\Models\InstructorProfile;
use App\Modules\Organization\Models\UserScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Instructor aktif yang boleh ditugaskan. Peran pusat melihat semua; pengguna lain hanya instructor yang berada
 * dalam cakupannya (profil dosen atau penugasan cakupan), sehingga daftar tidak membocorkan orang lintas cabang/organisasi.
 */
final class InstructorOptionService
{
    private const LIMIT = 20;

    public function __construct(
        private readonly ScopeContext $scopes,
    ) {}

    /** @return Builder<User> */
    public function eligible(): Builder
    {
        $query = User::role('instructor')->where('users.is_active', true);
        $scope = $this->scopes->forAuthenticated();

        if ($scope === null || $scope->central) {
            return $query;
        }

        // Model profil sudah disaring global scope; penugasan cakupan disaring manual.
        $assigned = UserScope::query()->select('user_id');
        $scope->applyTo($assigned, 'organization_id', 'branch_id');

        return $query->where(fn (Builder $w) => $w
            ->whereIn('users.id', InstructorProfile::query()->select('user_id'))
            ->orWhereIn('users.id', $assigned));
    }

    /**
     * @return array{data: array<int, array{value: string, label: string}>, has_more: bool}
     */
    public function search(string $term): array
    {
        $users = $this->eligible()
            ->when($term !== '', fn (Builder $q) => $q->where(
                fn (Builder $w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"),
            ))
            ->orderBy('name')
            ->limit(self::LIMIT + 1)
            ->get(['users.id', 'users.name', 'users.email']);

        return [
            'data' => $users->take(self::LIMIT)
                ->map(fn (User $u): array => ['value' => (string) $u->id, 'label' => "{$u->name} ({$u->email})"])
                ->values()->all(),
            'has_more' => $users->count() > self::LIMIT,
        ];
    }
}
