<?php

declare(strict_types=1);

namespace App\Core\Scope;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global scope Eloquent: menyaring model ber-cakupan menurut cakupan pengguna login (Anti-IDOR lintas cabang).
 * Kolom organisasi/cabang dapat disesuaikan (mis. tabel `organizations` memakai `id`, `branches` memakai `id` untuk cabang);
 * `branchColumn = null` berarti data hanya dibatasi per organisasi.
 *
 * @implements Scope<Model>
 */
final class AccessScopeGlobal implements Scope
{
    public function __construct(
        private readonly string $organizationColumn = 'organization_id',
        private readonly ?string $branchColumn = 'branch_id',
    ) {}

    public function apply(Builder $builder, Model $model): void
    {
        $scope = app(ScopeContext::class)->forAuthenticated();

        if ($scope === null) {
            return; // konteks sistem (konsol/seeder/job)
        }

        $scope->applyTo(
            $builder,
            $model->qualifyColumn($this->organizationColumn),
            $this->branchColumn === null ? null : $model->qualifyColumn($this->branchColumn),
        );
    }
}
