<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Models\Lesson;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

final class LessonService extends OutlineItemService
{
    protected function entity(): string
    {
        return 'lesson';
    }

    protected function siblings(Model $item): Builder
    {
        return Lesson::query()->where('course_module_id', $item->getAttribute('course_module_id'));
    }

    protected function guardDelete(Model $item): void
    {
        /** @var Lesson $item */
        throw_if($item->materials()->exists(), ValidationException::withMessages(['record' => 'Lesson masih memiliki materi. Hapus materinya lebih dulu.']));
    }

    public function courseIdOf(Model $item): int
    {
        /** @var Lesson $item */
        return $item->courseModule->course_id;
    }

    public function find(int $id): Lesson
    {
        return Lesson::query()->with('courseModule:id,course_id,title,is_published')->findOrFail($id);
    }

    /** @param  array<string, mixed>  $data */
    public function create(int $moduleId, array $data, User $actor): Lesson
    {
        $lesson = $this->insert(new Lesson, Lesson::query()->where('course_module_id', $moduleId), ['course_module_id' => $moduleId], $data, $actor);
        assert($lesson instanceof Lesson);

        return $lesson;
    }

    /** @param  array<string, mixed>  $data */
    public function update(Lesson $lesson, array $data, User $actor): void
    {
        $this->persist($lesson, $data, $actor);
    }
}
