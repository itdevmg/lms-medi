<?php

namespace Database\Seeders\Concerns;

use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Models\Course;
use App\Modules\Course\Models\CourseCategory;
use App\Modules\Organization\Models\Organization;

/** Pembantu seeder course: idempoten (kunci: kode), tidak menghapus apa pun. */
trait SeedsCourses
{
    protected function category(string $slug, string $name): CourseCategory
    {
        return CourseCategory::updateOrCreate(['slug' => $slug], ['name' => $name]);
    }

    protected function course(string $code, string $title, CourseContext $context, CourseCategory $category, ?Organization $organization, ?string $description = null): Course
    {
        $course = Course::updateOrCreate(
            ['code' => $code],
            ['title' => $title, 'description' => $description, 'context' => $context, 'category_id' => $category->id, 'organization_id' => $organization?->id, 'branch_id' => null, 'is_template' => true],
        );

        // Course Academic contoh adalah template pusat (dipakai semua cabang).
        // Status ditetapkan sistem, bukan input; contoh langsung Published agar bisa dibuatkan class.
        $course->forceFill(['status' => CourseStatus::Published])->save();

        return $course;
    }
}
