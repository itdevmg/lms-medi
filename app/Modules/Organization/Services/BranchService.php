<?php

declare(strict_types=1);

namespace App\Modules\Organization\Services;

use App\Core\Crud\CrudService;
use App\Core\Scope\ScopeGuard;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\Organization\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<Branch> */
final class BranchService extends CrudService
{
    protected const string LOG_NAME = 'organization';

    protected const string ENTITY = 'branch';

    protected const array SEARCHABLE = ['code', 'name'];

    protected const array SORTABLE = ['code', 'name', 'created_at'];

    protected const array FILTERABLE = ['organization_id'];

    protected const array WITH = ['organization:id,name'];

    /** Tabel yang memakai cabang; cabang yang masih dipakai tidak boleh dihapus. */
    private const USAGE = ['courses', 'classes', 'student_profiles', 'instructor_profiles', 'user_scopes'];

    public function __construct(
        ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
    ) {
        parent::__construct($audit);
    }

    protected function model(): string
    {
        return Branch::class;
    }

    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'organization_id' => (string) $record->organization_id,
            'organization_name' => $record->organization->name,
            'code' => $record->code,
            'name' => $record->name,
        ];
    }

    /** Cabang hanya dapat dikelola oleh pengguna yang mencakup seluruh organisasinya. */
    protected function guardSave(array $data, ?Model $record): void
    {
        $this->scopeGuard->check((int) $data['organization_id'], null, 'organization_id');
    }

    protected function guardDelete(Model $record): void
    {
        foreach (self::USAGE as $table) {
            if (DB::table($table)->where('branch_id', $record->getKey())->exists()) {
                throw ValidationException::withMessages(['record' => 'Cabang masih dipakai data lain (course, class, profil, atau cakupan pengguna).']);
            }
        }
    }

    /**
     * @return array<int, array{value: string, label: string, organization_id: string}>
     */
    public function options(): array
    {
        return Branch::query()->with('organization:id,name')->orderBy('name')->get(['id', 'organization_id', 'name'])
            ->map(fn (Branch $b): array => ['value' => (string) $b->id, 'label' => "{$b->organization->name} — {$b->name}", 'organization_id' => (string) $b->organization_id])->values()->all();
    }
}
