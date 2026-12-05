<?php

declare(strict_types=1);

use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Models\Course;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');

    $this->org = testOrganization('TPL');
    $this->a1 = testBranch($this->org, 'A1');
    $this->a2 = testBranch($this->org, 'A2');
    $this->admin = userAs('super_admin');

    $this->inst1 = scopeTo(userAs('instructor'), $this->org, $this->a1);
    $this->inst2 = scopeTo(userAs('instructor'), $this->org, $this->a2);

    $this->template = tplCourse('TPL1', isTemplate: true);
    $this->class1 = tplClass($this->template, $this->a1, $this->inst1, 'Kelas A1');
    $this->class2 = tplClass($this->template, $this->a2, $this->inst2, 'Kelas A2');

    $this->module = tplModule($this->template);
    $this->lesson = tplLesson($this->module);
    $this->core = tplMaterial($this->lesson, 'Inti', null);
    $this->local1 = tplMaterial($this->lesson, 'Lokal A1', $this->class1->id);
    $this->local2 = tplMaterial($this->lesson, 'Lokal A2', $this->class2->id);
});

function tplCourse(string $code, bool $isTemplate = false, ?int $branchId = null): Course
{
    $course = Course::create([
        'code' => $code, 'title' => "Course {$code}", 'context' => CourseContext::Academic,
        'organization_id' => testOrganization('TPL')->id, 'branch_id' => $branchId, 'is_template' => $isTemplate,
    ]);
    $course->forceFill(['status' => CourseStatus::Published])->save();

    return $course;
}

function tplClass(Course $course, $branch, $instructor, string $name): ClassRoom
{
    $class = ClassRoom::create(['course_id' => $course->id, 'name' => $name, 'semester_id' => null, 'status' => 'open', 'organization_id' => $course->organization_id, 'branch_id' => $branch->id]);
    $class->instructors()->sync([$instructor->id]);

    return $class;
}

function tplModule(Course $course): CourseModule
{
    $module = (new CourseModule(['title' => 'Modul']))->forceFill(['course_id' => $course->id, 'position' => 1, 'is_published' => true]);
    $module->save();

    return $module;
}

function tplLesson(CourseModule $module): Lesson
{
    $lesson = (new Lesson(['title' => 'Lesson']))->forceFill(['course_module_id' => $module->id, 'position' => 1, 'is_published' => true]);
    $lesson->save();

    return $lesson;
}

function tplMaterial(Lesson $lesson, string $title, ?int $classId): LearningMaterial
{
    static $position = 0;
    $material = (new LearningMaterial(['type' => MaterialType::RichText, 'title' => $title, 'body' => '<p>isi</p>']))
        ->forceFill(['lesson_id' => $lesson->id, 'class_id' => $classId, 'position' => ++$position, 'is_published' => true]);
    $material->save();

    return $material;
}

function tplPayload(array $over = []): array
{
    return array_merge(['type' => 'rich_text', 'title' => 'Baru', 'body' => '<p>x</p>'], $over);
}

// ---------------------------------------------------------------- penandaan template

it('lets only template managers mark a course as a central template, and only without a branch', function (): void {
    $plain = tplCourse('PLAIN');
    $payload = ['code' => 'PLAIN', 'title' => 'Course PLAIN', 'context' => 'academic', 'organization_id' => $this->org->id, 'branch_id' => '', 'category_id' => ''];

    $editor = userAs('instructor');
    $editor->givePermissionTo('course.update');
    scopeTo($editor, $this->org, null);
    $this->actingAs($editor)->put("/admin/courses/{$plain->id}", $payload + ['is_template' => '1'])->assertSessionHasErrors('is_template');
    expect($plain->fresh()->is_template)->toBeFalse();

    $this->actingAs($this->admin)->put("/admin/courses/{$plain->id}", array_merge($payload, ['branch_id' => $this->a1->id, 'is_template' => '1']))->assertSessionHasErrors('is_template'); // terikat cabang
    $this->put("/admin/courses/{$plain->id}", $payload + ['is_template' => '1'])->assertRedirect();

    expect($plain->fresh()->is_template)->toBeTrue()
        ->and(DB::table('activity_logs')->where('description', 'course.updated')->where('subject_id', $plain->id)->value('properties'))->toContain('is_template');
});

it('keeps the template flag when the field is omitted on update', function (): void {
    $this->actingAs($this->admin)->put("/admin/courses/{$this->template->id}", [
        'code' => 'TPL1', 'title' => 'Judul Baru', 'context' => 'academic', 'organization_id' => $this->org->id, 'branch_id' => '', 'category_id' => '',
    ])->assertRedirect();

    expect($this->template->fresh()->is_template)->toBeTrue();
});

// ---------------------------------------------------------------- materi inti dilindungi

it('keeps branch instructors from changing the core content of a template', function (): void {
    $this->actingAs($this->inst1);

    $this->get("/learning/courses/{$this->template->id}")->assertOk()->assertInertia(fn ($page) => $page->where('can_manage', false));

    $this->post("/learning/courses/{$this->template->id}/modules", ['title' => 'X'])->assertForbidden();
    $this->put("/learning/modules/{$this->module->id}", ['title' => 'X'])->assertForbidden();
    $this->put("/learning/lessons/{$this->lesson->id}", ['title' => 'X'])->assertForbidden();
    $this->post("/learning/lessons/{$this->lesson->id}/materials", tplPayload())->assertForbidden();
    $this->get("/learning/materials/{$this->core->id}/edit")->assertForbidden();
    $this->put("/learning/materials/{$this->core->id}", ['title' => 'X'])->assertForbidden();
    $this->delete("/learning/materials/{$this->core->id}")->assertForbidden();
    $this->post("/learning/materials/{$this->core->id}/move", ['direction' => 'up'])->assertForbidden();
    $this->post("/learning/materials/{$this->core->id}/publish", ['published' => false])->assertForbidden();

    expect($this->core->fresh()->title)->toBe('Inti')->and($this->core->fresh()->is_published)->toBeTrue();
});

it('lets central managers edit the core: course.template holders, learning.manage_all holders and the super admin', function (): void {
    $templateManager = userAs('instructor');
    $templateManager->givePermissionTo('course.template');
    scopeTo($templateManager, $this->org, null);      // pengelola pusat tetap ber-cakupan organisasi
    $allManager = userAs('instructor');
    $allManager->givePermissionTo('learning.manage_all');
    scopeTo($allManager, $this->org, null);

    foreach ([$templateManager, $allManager, $this->admin] as $user) {
        $this->actingAs($user)->put("/learning/materials/{$this->core->id}", ['title' => 'Diperbaiki pusat', 'body' => '<p>revisi pusat</p>'])->assertSessionHasNoErrors()->assertRedirect();
    }

    expect($this->core->fresh()->title)->toBe('Diperbaiki pusat');
});

it('shows one core material to every class using the template, with no duplicated data', function (): void {
    foreach ([$this->inst1, $this->inst2] as $instructor) {
        $this->actingAs($instructor)->get("/learning/lessons/{$this->lesson->id}")
            ->assertInertia(fn ($page) => $page->where('lesson.materials', fn ($materials) => collect($materials)->pluck('id')->contains($this->core->id)));
    }

    expect(LearningMaterial::where('title', 'Inti')->count())->toBe(1);
});

// ---------------------------------------------------------------- materi lokal

it('lets an instructor add, change, publish and delete local material only for their own class', function (): void {
    $this->actingAs($this->inst1);

    $this->post("/learning/lessons/{$this->lesson->id}/materials", tplPayload(['title' => 'Tambahan', 'class_id' => (string) $this->class1->id]))
        ->assertRedirect("/learning/lessons/{$this->lesson->id}");
    $mine = LearningMaterial::where('title', 'Tambahan')->firstOrFail();
    expect($mine->class_id)->toBe($this->class1->id)->and($mine->created_by)->toBe($this->inst1->id);

    $this->put("/learning/materials/{$mine->id}", ['title' => 'Tambahan 2', 'body' => '<p>revisi</p>'])->assertSessionHasNoErrors()->assertRedirect();
    $this->post("/learning/materials/{$mine->id}/publish", ['published' => false])->assertRedirect();
    expect($mine->fresh()->title)->toBe('Tambahan 2')->and($mine->fresh()->is_published)->toBeFalse();

    $this->delete("/learning/materials/{$mine->id}")->assertRedirect();
    expect(LearningMaterial::withTrashed()->find($mine->id)->trashed())->toBeTrue();
});

it('forbids touching local material of another class or adding material to another class (IDOR)', function (): void {
    $this->actingAs($this->inst1);

    $this->post("/learning/lessons/{$this->lesson->id}/materials", tplPayload(['class_id' => $this->class2->id]))->assertForbidden();
    $this->put("/learning/materials/{$this->local2->id}", ['title' => 'X'])->assertForbidden();
    $this->delete("/learning/materials/{$this->local2->id}")->assertForbidden();
    $this->post("/learning/materials/{$this->local2->id}/publish", ['published' => false])->assertForbidden();

    expect($this->local2->fresh()->title)->toBe('Lokal A2');
});

it('rejects a class that belongs to a different course for local material', function (): void {
    $other = tplCourse('OTHER');
    $otherClass = tplClass($other, $this->a1, $this->inst1, 'Kelas lain');

    $this->actingAs($this->admin)->post("/learning/lessons/{$this->lesson->id}/materials", tplPayload(['class_id' => $otherClass->id]))->assertSessionHasErrors('class_id');
});

it('does not let the class of a material change after creation', function (): void {
    $this->actingAs($this->admin)->put("/learning/materials/{$this->local1->id}", ['title' => 'X', 'class_id' => $this->class2->id])->assertSessionHasErrors('class_id');

    expect($this->local1->fresh()->class_id)->toBe($this->class1->id);
});

it('shows core plus only the local material of the classes the viewer manages', function (): void {
    $titles = fn ($response) => collect($response->viewData('page')['props']['lesson']['materials'])->pluck('title')->sort()->values()->all();

    expect($titles($this->actingAs($this->inst1)->get("/learning/lessons/{$this->lesson->id}")))->toBe(['Inti', 'Lokal A1'])
        ->and($titles($this->actingAs($this->inst2)->get("/learning/lessons/{$this->lesson->id}")))->toBe(['Inti', 'Lokal A2'])
        ->and($titles($this->actingAs($this->admin)->get("/learning/lessons/{$this->lesson->id}")))->toBe(['Inti', 'Lokal A1', 'Lokal A2']);
});

it('hides other classes local material by id (view and download) and counts only visible material in the outline', function (): void {
    $this->actingAs($this->inst1);

    $this->get("/learning/materials/{$this->local1->id}")->assertOk();
    $this->get("/learning/materials/{$this->local2->id}")->assertNotFound();
    $this->get("/learning/materials/{$this->local2->id}/download")->assertNotFound();

    $this->get("/learning/courses/{$this->template->id}")
        ->assertInertia(fn ($page) => $page->where('modules.0.lessons.0.materials_count', 2)); // inti + lokal A1
    $this->actingAs($this->admin)->get("/learning/courses/{$this->template->id}")
        ->assertInertia(fn ($page) => $page->where('modules.0.lessons.0.materials_count', 3));
});

it('flags per material whether the viewer may edit it', function (): void {
    $this->actingAs($this->inst1)->get("/learning/lessons/{$this->lesson->id}")
        ->assertInertia(fn ($page) => $page
            ->where('can_manage', false)
            ->where('can_add_material', true)
            ->where('lesson.materials', function ($materials) {
                $byTitle = collect($materials)->keyBy('title');

                return $byTitle['Inti']['can_edit'] === false && $byTitle['Lokal A1']['can_edit'] === true;
            }));
});

it('offers the create form only to someone who can add core or local material', function (): void {
    $this->actingAs($this->inst1)->get("/learning/lessons/{$this->lesson->id}/materials/create")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('can_core', false)->has('classes', 1)->where('classes.0.value', (string) $this->class1->id));

    $stranger = scopeTo(userAs('instructor'), $this->org, $this->a1);
    $this->actingAs($stranger)->get("/learning/lessons/{$this->lesson->id}/materials/create")->assertForbidden();

    $this->actingAs($this->admin)->get("/learning/lessons/{$this->lesson->id}/materials/create")
        ->assertInertia(fn ($page) => $page->where('can_core', true)->has('classes', 2));
});

it('stores a local file under the course folder and serves it only to managers of that class', function (): void {
    $this->actingAs($this->inst1)->post("/learning/lessons/{$this->lesson->id}/materials", [
        'type' => 'pdf', 'title' => 'Silabus lokal', 'class_id' => $this->class1->id, 'file' => UploadedFile::fake()->create('s.pdf', 5, 'application/pdf'),
    ])->assertRedirect();
    $material = LearningMaterial::where('title', 'Silabus lokal')->firstOrFail();

    $this->get("/learning/materials/{$material->id}/download")->assertOk();
    $this->actingAs($this->inst2)->get("/learning/materials/{$material->id}/download")->assertNotFound();
    $this->actingAs(userAs('student'))->get("/learning/materials/{$material->id}/download")->assertNotFound(); // tanpa cakupan: tidak terlihat
});

// ---------------------------------------------------------------- course biasa tidak berubah & aturan class

it('keeps the normal course behaviour: the teaching instructor manages the core of a non-template course', function (): void {
    $plain = tplCourse('NORMAL');
    tplClass($plain, $this->a1, $this->inst1, 'Kelas biasa');

    $this->actingAs($this->inst1)->post("/learning/courses/{$plain->id}/modules", ['title' => 'Modul saya'])->assertRedirect();
    expect(CourseModule::where('course_id', $plain->id)->where('title', 'Modul saya')->exists())->toBeTrue();
});

it('lets every branch of the organization open classes on a template, but ties a branch-owned course to its branch', function (): void {
    $this->actingAs($this->admin);
    $payload = fn (Course $course, $branch) => ['course_id' => $course->id, 'name' => 'Baru '.uniqid(), 'semester_id' => '', 'branch_id' => $branch->id, 'capacity' => 20, 'status' => 'open', 'instructor_ids' => [($branch->is($this->a1) ? $this->inst1 : $this->inst2)->id]];

    // Course Academic memerlukan semester: buat satu.
    $year = AcademicYear::create(['name' => '2026/2027', 'start_date' => '2026-08-01', 'end_date' => '2027-07-31']);
    $semester = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'start_date' => '2026-08-01', 'end_date' => '2027-01-31']);
    $withSemester = fn (array $p): array => array_merge($p, ['semester_id' => $semester->id]);

    $this->post('/admin/classes', $withSemester($payload($this->template, $this->a1)))->assertRedirect();
    $this->post('/admin/classes', $withSemester($payload($this->template, $this->a2)))->assertRedirect();

    $owned = tplCourse('OWNED', branchId: $this->a1->id);
    $this->post('/admin/classes', $withSemester($payload($owned, $this->a2)))->assertSessionHasErrors('branch_id'); // cabang lain
    $this->post('/admin/classes', $withSemester($payload($owned, $this->a1)))->assertRedirect();                    // cabang pemilik
});

it('exposes the template flag in the course list and can filter by it', function (): void {
    tplCourse('PLAIN2');

    $this->actingAs($this->admin)->get('/admin/courses?is_template=1')
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.code', 'TPL1')->where('items.data.0.is_template', '1'));
});
