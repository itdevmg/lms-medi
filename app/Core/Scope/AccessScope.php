<?php

declare(strict_types=1);

namespace App\Core\Scope;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Cakupan data seorang pengguna: kumpulan pasangan (organisasi, cabang). Cabang null berarti seluruh cabang
 * pada organisasi itu. Peran pusat (`central`) tidak dibatasi, tetapi akses ke luar cakupannya sendiri dicatat di audit.
 *
 * Aturan baca vs ubah berbeda: data tanpa cabang (mis. template course pusat) boleh DIBACA siapa pun
 * di organisasinya, tetapi hanya pemilik cakupan yang meliputi persis cabang itu (atau seluruh organisasi) yang boleh MENGUBAHNYA.
 */
final class AccessScope
{
    /**
     * @param  list<array{0: int, 1: int|null}>  $pairs  (organization_id, branch_id|null)
     */
    public function __construct(
        public readonly bool $central,
        private readonly array $pairs,
    ) {}

    /** Pasangan cakupan milik sendiri (tanpa mempedulikan status pusat). */
    public function hasOwnScope(): bool
    {
        return $this->pairs !== [];
    }

    /** Boleh mengubah/membuat data pada (organisasi, cabang) ini. */
    public function covers(?int $organizationId, ?int $branchId): bool
    {
        return $this->central || $this->coversOwn($organizationId, $branchId);
    }

    /** Dicakup oleh pasangan milik sendiri (mengabaikan status pusat) — dasar audit akses lintas cabang. */
    public function coversOwn(?int $organizationId, ?int $branchId): bool
    {
        foreach ($this->pairs as [$org, $branch]) {
            if ($org === $organizationId && ($branch === null || $branch === $branchId)) {
                return true;
            }
        }

        return false;
    }

    /** Boleh melihat: dicakup, atau data tanpa cabang pada organisasi yang sama. */
    public function canRead(?int $organizationId, ?int $branchId): bool
    {
        if ($this->covers($organizationId, $branchId)) {
            return true;
        }

        if ($branchId !== null) {
            return false;
        }

        foreach ($this->pairs as [$org]) {
            if ($org === $organizationId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Menyaring query agar hanya memuat data yang boleh dibaca. Tanpa cakupan sama sekali → tidak ada hasil
     * (deny by default). Peran pusat tidak disaring.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>|QueryBuilder  $query
     */
    public function applyTo(Builder|QueryBuilder $query, string $organizationColumn, ?string $branchColumn = null): void
    {
        if ($this->central) {
            return;
        }

        if ($this->pairs === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function ($outer) use ($organizationColumn, $branchColumn): void {
            foreach ($this->pairs as [$org, $branch]) {
                $outer->orWhere(function ($pair) use ($org, $branch, $organizationColumn, $branchColumn): void {
                    $pair->where($organizationColumn, $org);

                    if ($branch !== null && $branchColumn !== null) {
                        $pair->where(fn ($b) => $b->where($branchColumn, $branch)->orWhereNull($branchColumn));
                    }
                });
            }
        });
    }

    /**
     * Organisasi yang dicakup; null = semua (peran pusat).
     *
     * @return list<int>|null
     */
    public function organizationIds(): ?array
    {
        return $this->central ? null : array_values(array_unique(array_map(fn (array $p): int => $p[0], $this->pairs)));
    }
}
