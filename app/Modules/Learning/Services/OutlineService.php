<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Modules\Course\Models\Course;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Query murni (CQS) kerangka konten. Pengelola melihat semuanya; pembaca lain hanya rantai yang
 * seluruhnya diterbitkan (modul → lesson → materi).
 */
final class OutlineService
{
    public function __construct(
        private readonly VideoEmbed $video,
    ) {}

    /**
     * @param  list<int>|null  $classIds  class yang materi lokalnya terlihat (null = semua); materi inti selalu terlihat
     * @return array<int, array<string, mixed>>
     */
    public function outline(Course $course, bool $includeUnpublished, ?array $classIds = null): array
    {
        return CourseModule::query()
            ->where('course_id', $course->getKey())
            ->when(! $includeUnpublished, fn ($q) => $q->where('is_published', true))
            ->with(['lessons' => fn ($q) => $q
                ->when(! $includeUnpublished, fn ($w) => $w->where('is_published', true))
                ->withCount(['materials' => $this->materialFilter($includeUnpublished, $classIds)])])
            ->orderBy('position')
            ->get()
            ->map(fn (CourseModule $m): array => [
                'id' => $m->id,
                'title' => $m->title,
                'description' => $m->description ?? '',
                'is_published' => $m->is_published,
                'lessons' => $m->lessons->map(fn (Lesson $l): array => [
                    'id' => $l->id,
                    'title' => $l->title,
                    'is_published' => $l->is_published,
                    'materials_count' => $l->materials_count,
                ])->values()->all(),
            ])->values()->all();
    }

    /**
     * @param  list<int>|null  $classIds
     * @return array<string, mixed>
     */
    public function lesson(Lesson $lesson, bool $includeUnpublished, ?array $classIds = null): array
    {
        $lesson->loadMissing('courseModule:id,course_id,title,is_published');
        $this->assertVisible($includeUnpublished, $lesson->is_published, $lesson->courseModule->is_published);

        return [
            'id' => $lesson->id,
            'title' => $lesson->title,
            'is_published' => $lesson->is_published,
            'module_id' => $lesson->course_module_id,
            'module_title' => $lesson->courseModule->title,
            'course_id' => $lesson->courseModule->course_id,
            'materials' => $lesson->materials()->with('classRoom:id,name')->tap($this->materialFilter($includeUnpublished, $classIds))
                ->get()
                ->map(fn (LearningMaterial $m): array => $this->summary($m))
                ->values()->all(),
        ];
    }

    /**
     * @param  list<int>|null  $classIds
     * @return array<string, mixed>
     */
    public function material(LearningMaterial $material, bool $includeUnpublished, ?array $classIds = null): array
    {
        $material->loadMissing(['lesson.courseModule:id,course_id,title,is_published', 'classRoom:id,name']);
        $lesson = $material->lesson;
        $this->assertVisible($includeUnpublished, $material->is_published, $lesson->is_published, $lesson->courseModule->is_published);
        $localVisible = $material->class_id === null || $classIds === null || in_array($material->class_id, $classIds, true);
        if (! $localVisible) {
            throw new ModelNotFoundException;
        }

        return $this->summary($material) + [
            'body' => $material->body ?? '',
            'embed_url' => $material->url !== null ? $this->video->resolve($material->url) : null,
            'lesson_id' => $lesson->id,
            'lesson_title' => $lesson->title,
            'module_title' => $lesson->courseModule->title,
            'course_id' => $lesson->courseModule->course_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(LearningMaterial $m): array
    {
        return [
            'id' => $m->id,
            'type' => $m->type->value,
            'type_label' => $m->type->label(),
            'title' => $m->title,
            'url' => $m->url ?? '',
            'is_published' => $m->is_published,
            'class_id' => $m->class_id === null ? '' : (string) $m->class_id,
            'class_name' => $m->classRoom?->name,
            'has_file' => $m->hasFile(),
            'original_name' => $m->original_name ?? '',
            'size_bytes' => $m->size_bytes,
        ];
    }

    /**
     * Penyaring materi yang terlihat: yang diterbitkan (bagi non-pengelola), dan materi inti atau materi lokal
     * dari class yang boleh dilihat.
     *
     * @param  list<int>|null  $classIds
     */
    private function materialFilter(bool $includeUnpublished, ?array $classIds): Closure
    {
        return fn ($query) => $query
            ->when(! $includeUnpublished, fn ($q) => $q->where('is_published', true))
            ->when($classIds !== null, fn ($q) => $q->where(fn ($w) => $w->whereNull('class_id')->orWhereIn('class_id', $classIds)));
    }

    private function assertVisible(bool $includeUnpublished, bool ...$chain): void
    {
        if (! $includeUnpublished && in_array(false, $chain, true)) {
            throw new ModelNotFoundException;
        }
    }
}
