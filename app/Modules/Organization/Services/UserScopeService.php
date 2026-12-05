<?php

declare(strict_types=1);

namespace App\Modules\Organization\Services;

use App\Core\Crud\CrudService;
use App\Core\Scope\ScopeGuard;
use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\Organization\Models\UserScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Penugasan cakupan data pengguna (organisasi + cabang opsional). Cakupan menentukan data apa yang boleh dilihat
 * pengguna non-pusat; pengguna hanya dapat memberi cakupan yang ada di dalam cakupannya sendiri.
 *
 * @extends CrudService<UserScope>
 */
final class UserScopeService extends CrudService
{
    protected const string LOG_NAME = 'organization';

    protected const string ENTITY = 'user_scope';

    protected const array SEARCHABLE = [];

    protected const array SORTABLE = ['created_at'];

    protected const string DEFAULT_SORT = 'created_at';

    protected const array FILTERABLE = ['organization_id', 'branch_id'];

    protected const array WITH = ['user:id,name,email', 'organization:id,name', 'branch:id,name'];

    public function __construct(
        ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
    ) {
        parent::__construct($audit);
    }

    protected function model(): string
    {
        return UserScope::class;
    }

    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'user_id' => (string) $record->user_id,
            'user_name' => $record->user->name,
            'user_email' => $record->user->email,
            'organization_id' => (string) $record->organization_id,
            'organization_name' => $record->organization->name,
            'branch_id' => $record->branch_id === null ? '' : (string) $record->branch_id,
            'branch_name' => $record->branch === null ? 'Semua cabang' : $record->branch->name,
        ];
    }

    public function create(array $data, User $actor): Model
    {
        return parent::create($this->normalize($data), $actor);
    }

    protected function guardSave(array $data, ?Model $record): void
    {
        throw_if($record !== null, ValidationException::withMessages(['record' => 'Cakupan tidak diubah; hapus lalu tambahkan yang baru.']));

        $this->scopeGuard->check((int) $data['organization_id'], $data['branch_id'] === null ? null : (int) $data['branch_id']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $data['branch_id'] = blank($data['branch_id'] ?? null) ? null : (int) $data['branch_id'];

        return $data;
    }
}
