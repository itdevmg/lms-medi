<?php

declare(strict_types=1);

use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Models\Course;
use App\Modules\Course\Models\CourseCategory;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    $this->admin = userAs('super_admin');
});

function coursePayload(array $over = []): array
{
    return array_merge(['code' => 'IF101', 'title' => 'Algoritma', 'context' => 'academic', 'category_id' => '', 'description' => '', 'objectives' => '', 'organization_id' => testOrganization()->id, 'branch_id' => ''], $over);
}

it('requires login and course permissions', function (): void {
    $this->get('/admin/courses')->assertRedirect('/login');

    foreach (['instructor', 'student'] as $role) {
        $this->actingAs(userAs($role))->get('/admin/courses')->assertForbidden();
        $this->actingAs(userAs($role))->post('/admin/courses', coursePayload())->assertForbidden();
        $this->actingAs(userAs($role))->post('/admin/courses/1/publish')->assertForbidden();
    }
});

it('creates a course as draft with the creator recorded and never trusts status from input', function (): void {
    $this->actingAs($this->admin)->post('/admin/courses', coursePayload(['status' => 'published', 'created_by' => 999]))
        ->assertRedirect('/admin/courses');

    $course = Course::firstOrFail();
    expect($course->status)->toBe(CourseStatus::Draft)
        ->and($course->created_by)->toBe($this->admin->id)
        ->and($course->context)->toBe(CourseContext::Academic)
        ->and(DB::table('activity_logs')->where('description', 'course.created')->count())->toBe(1);
});

it('enforces unique code, valid context and existing category', function (): void {
    Course::create(['code' => 'IF101', 'title' => 'Ada', 'context' => CourseContext::Academic]);
    $this->actingAs($this->admin);

    $this->post('/admin/courses', coursePayload())->assertSessionHasErrors('code');
    $this->post('/admin/courses', coursePayload(['code' => 'X1', 'context' => 'lain']))->assertSessionHasErrors('context');
    $this->post('/admin/courses', coursePayload(['code' => 'X2', 'category_id' => 999]))->assertSessionHasErrors('category_id');
});

it('moves a course through draft, published, archived with an audit trail and rejects invalid transitions', function (): void {
    $course = Course::create(['code' => 'IF101', 'title' => 'A', 'context' => CourseContext::Academic]);
    $course->forceFill(['status' => CourseStatus::Draft])->save();
    $this->actingAs($this->admin);

    $this->post("/admin/courses/{$course->id}/restore")->assertSessionHasErrors('record'); // Draft → Draft
    $this->post("/admin/courses/{$course->id}/publish")->assertRedirect();
    expect($course->fresh()->status)->toBe(CourseStatus::Published);

    $this->post("/admin/courses/{$course->id}/publish")->assertSessionHasErrors('record'); // Published → Published
    $this->post("/admin/courses/{$course->id}/archive")->assertRedirect();
    $this->post("/admin/courses/{$course->id}/restore")->assertRedirect();

    expect($course->fresh()->status)->toBe(CourseStatus::Draft)
        ->and(DB::table('activity_logs')->where('description', 'course.status_changed')->count())->toBe(3);
});

it('only lets a draft course be deleted (soft); others must be archived', function (): void {
    $draft = Course::create(['code' => 'D1', 'title' => 'Draft', 'context' => CourseContext::Academic]);
    $published = Course::create(['code' => 'P1', 'title' => 'Pub', 'context' => CourseContext::Academic]);
    $published->forceFill(['status' => CourseStatus::Published])->save();
    $this->actingAs($this->admin);

    $this->delete("/admin/courses/{$published->id}")->assertSessionHasErrors('record');
    expect(Course::find($published->id))->not->toBeNull();

    $this->delete("/admin/courses/{$draft->id}")->assertRedirect();
    expect(Course::withTrashed()->find($draft->id)->trashed())->toBeTrue();
});

it('filters courses by status and searches by title', function (): void {
    $a = Course::create(['code' => 'A1', 'title' => 'Basis Data', 'context' => CourseContext::Academic]);
    $a->forceFill(['status' => CourseStatus::Published])->save();
    Course::create(['code' => 'B1', 'title' => 'Jaringan', 'context' => CourseContext::Academic])->forceFill(['status' => CourseStatus::Draft])->save();

    $this->actingAs($this->admin)->get('/admin/courses?status=published')
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.code', 'A1'));
    $this->get('/admin/courses?search=Jaringan')
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.code', 'B1'));
});

it('manages categories, derives a unique slug and blocks deleting one in use', function (): void {
    $this->actingAs($this->admin)->post('/admin/course-categories', ['name' => 'Teknologi Informasi'])->assertRedirect();
    $category = CourseCategory::firstOrFail();
    expect($category->slug)->toBe('teknologi-informasi');

    $this->post('/admin/course-categories', ['name' => 'Teknologi Informasi'])->assertSessionHasErrors('name');
    $this->post('/admin/course-categories', ['name' => 'teknologi  informasi!'])->assertSessionHasErrors('name'); // slug sama

    Course::create(['code' => 'C1', 'title' => 'X', 'context' => CourseContext::Academic, 'category_id' => $category->id]);
    $this->delete("/admin/course-categories/{$category->id}")->assertSessionHasErrors('record');
});
