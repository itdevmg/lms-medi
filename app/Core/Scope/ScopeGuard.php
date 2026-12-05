<?php

declare(strict_types=1);

namespace App\Core\Scope;

use App\Modules\Organization\Models\Branch;
use Illuminate\Validation\ValidationException;

/**
 * Pemeriksaan cakupan saat MEMBUAT/MENGUBAH data (global scope hanya menyaring pembacaan):
 * cabang harus milik organisasi itu, dan pengguna login harus mencakup (organisasi, cabang) tujuan.
 * Konteks sistem (tanpa pengguna login) tidak dibatasi.
 */
final class ScopeGuard
{
    public function __construct(
        private readonly ScopeContext $scopes,
    ) {}

    public function check(?int $organizationId, ?int $branchId, string $field = 'branch_id'): void
    {
        if ($branchId !== null) {
            $belongs = Branch::query()->whereKey($branchId)->where('organization_id', $organizationId)->exists();
            throw_unless($belongs, ValidationException::withMessages([$field => 'Cabang bukan bagian dari organisasi yang dipilih.']));
        }

        $scope = $this->scopes->forAuthenticated();

        throw_if(
            $scope !== null && ! $scope->covers($organizationId, $branchId),
            ValidationException::withMessages([$field => 'Di luar cakupan akses Anda.']),
        );
    }
}
