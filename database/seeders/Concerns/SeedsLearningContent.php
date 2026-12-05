<?php

namespace Database\Seeders\Concerns;

use App\Modules\Course\Models\Course;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use Illuminate\Database\Eloquent\Model;

/** Pembantu seeder konten pembelajaran: kunci induk + judul, idempoten, tidak menghapus apa pun. */
trait SeedsLearningContent
{
    protected function module(Course $course, string $title, string $description, int $position, bool $published): CourseModule
    {
        $module = $this->upsert(CourseModule::class, ['course_id' => $course->id, 'title' => $title], ['description' => $description], ['position' => $position, 'is_published' => $published]);
        assert($module instanceof CourseModule);

        return $module;
    }

    protected function lesson(CourseModule $module, string $title, int $position, bool $published): Lesson
    {
        $lesson = $this->upsert(Lesson::class, ['course_module_id' => $module->id, 'title' => $title], [], ['position' => $position, 'is_published' => $published]);
        assert($lesson instanceof Lesson);

        return $lesson;
    }

    /** @param  array<string, mixed>  $content */
    protected function material(Lesson $lesson, MaterialType $type, string $title, int $position, bool $published, array $content, ?int $classId = null): void
    {
        $this->upsert(
            LearningMaterial::class,
            ['lesson_id' => $lesson->id, 'title' => $title],
            ['type' => $type, 'body' => $content['body'] ?? null, 'url' => $content['url'] ?? null],
            ['position' => $position, 'is_published' => $published, 'class_id' => $classId],
        );
    }

    /**
     * Kunci induk, urutan, dan status adalah atribut sistem (tidak mass-assignable), sehingga diisi lewat forceFill.
     *
     * @param  class-string<Model>  $class
     * @param  array<string, mixed>  $keys
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $system
     */
    protected function upsert(string $class, array $keys, array $values, array $system): Model
    {
        $model = $class::query()->where($keys)->first() ?? new $class;
        $model->forceFill($keys)->fill($values)->forceFill($system)->save();

        return $model;
    }
}
