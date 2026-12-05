<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Models\CourseModule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

final class ModuleService extends OutlineItemService
{
    protected function entity(): string
    {
        return 'module';
    }

    protected function siblings(Model $item): Builder
    {
        return CourseModule::query()->where('course_id', $item->getAttribute('course_id'));
    }

    protected function guardDelete(Model $item): void
    {
        /** @var CourseModule $item */
        throw_if($item->lessons()->exists(), ValidationException::withMessages(['record' => 'Modul masih memiliki lesson. Hapus atau pindahkan lesson lebih dulu.']));
    }

    public function courseIdOf(Model $item): int
    {
        /** @var CourseModule $item */
        return $item->course_id;
    }

    public function find(int $id): CourseModule
    {
        return CourseModule::query()->findOrFail($id);
    }

    /** @param  array<string, mixed>  $data */
    public function create(int $courseId, array $data, User $actor): CourseModule
    {
        $module = $this->insert(new CourseModule, CourseModule::query()->where('course_id', $courseId), ['course_id' => $courseId], $data, $actor);
        assert($module instanceof CourseModule);

        return $module;
    }

    /** @param  array<string, mixed>  $data */
    public function update(CourseModule $module, array $data, User $actor): void
    {
        $this->persist($module, $data, $actor);
    }
}
