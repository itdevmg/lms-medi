<?php

declare(strict_types=1);

namespace App\Modules\Course\Services;

use App\Core\Crud\CrudService;
use App\Models\User;
use App\Modules\Course\Models\CourseCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<CourseCategory> */
final class CourseCategoryService extends CrudService
{
    protected const string LOG_NAME = 'course';

    protected const string ENTITY = 'course_category';

    protected function model(): string
    {
        return CourseCategory::class;
    }

    protected function present(Model $record): array
    {
        return ['id' => $record->id, 'name' => $record->name, 'slug' => $record->slug];
    }

    protected function guardDelete(Model $record): void
    {
        if ($record->courses()->exists()) {
            throw ValidationException::withMessages(['record' => 'Kategori masih dipakai course.']);
        }
    }

    public function create(array $data, User $actor): Model
    {
        return parent::create($this->withSlug($data), $actor);
    }

    public function update(int $id, array $data, User $actor): Model
    {
        return parent::update($id, $this->withSlug($data), $actor);
    }

    /** Slug diturunkan dari nama; dua nama berbeda yang menghasilkan slug sama ditolak. */
    protected function guardSave(array $data, ?Model $record): void
    {
        $taken = CourseCategory::withTrashed()
            ->where('slug', $data['slug'])
            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
            ->exists();

        throw_if($taken, ValidationException::withMessages(['name' => 'Nama terlalu mirip dengan kategori lain.']));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withSlug(array $data): array
    {
        $data['slug'] = Str::slug((string) $data['name']);

        return $data;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function options(): array
    {
        return CourseCategory::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (CourseCategory $c): array => ['value' => (string) $c->id, 'label' => $c->name])->values()->all();
    }
}
