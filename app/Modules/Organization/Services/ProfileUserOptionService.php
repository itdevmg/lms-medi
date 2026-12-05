<?php

declare(strict_types=1);

namespace App\Modules\Organization\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Mencari pengguna yang layak diberi profil (belum punya profil), untuk dropdown pencarian ke server. */
final class ProfileUserOptionService
{
    private const LIMIT = 20;

    /**
     * @return array{data: array<int, array{value: string, label: string}>, has_more: bool}
     */
    public function search(string $kind, string $term): array
    {
        $users = User::query()
            ->where('is_active', true)
            ->when($kind === 'student', fn (Builder $q) => $q->role('student')->whereDoesntHave('studentProfile'))
            // kind=user: semua pengguna aktif (untuk penugasan cakupan)
            ->when($kind === 'instructor', fn (Builder $q) => $q->role('instructor')->whereDoesntHave('instructorProfile'))
            ->when($term !== '', fn (Builder $q) => $q->where(
                fn (Builder $w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"),
            ))
            ->orderBy('name')
            ->limit(self::LIMIT + 1)
            ->get(['id', 'name', 'email']);

        return [
            'data' => $users->take(self::LIMIT)
                ->map(fn (User $u): array => ['value' => (string) $u->id, 'label' => "{$u->name} ({$u->email})"])
                ->values()->all(),
            'has_more' => $users->count() > self::LIMIT,
        ];
    }
}
