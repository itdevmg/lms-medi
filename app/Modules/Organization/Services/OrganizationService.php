<?php

declare(strict_types=1);

namespace App\Modules\Organization\Services;

use App\Core\Crud\CrudService;
use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<Organization> */
final class OrganizationService extends CrudService
{
    protected const string LOG_NAME = 'organization';

    protected const string ENTITY = 'organization';

    protected const array SEARCHABLE = ['code', 'name'];

    protected const array SORTABLE = ['code', 'name', 'created_at'];

    protected function model(): string
    {
        return Organization::class;
    }

    protected function present(Model $record): array
    {
        return ['id' => $record->id, 'code' => $record->code, 'name' => $record->name];
    }

    protected function guardDelete(Model $record): void
    {
        if ($record->studyPrograms()->exists()) {
            throw ValidationException::withMessages(['record' => 'Organisasi masih memiliki program studi.']);
        }
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function options(): array
    {
        return Organization::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (Organization $i): array => ['value' => (string) $i->id, 'label' => $i->name])->values()->all();
    }
}
