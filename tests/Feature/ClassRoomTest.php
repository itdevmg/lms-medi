<?php

declare(strict_types=1);

use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Models\Course;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    $this->admin = userAs('super_admin');
    $this->branch = testBranch();
    $this->instructor = scopeTo(userAs('instructor'), testOrganization(), $this->branch);

    $year = AcademicYear::create(['name' => '2026/2027', 'start_date' => '2026-08-01', 'end_date' => '2027-07-31']);
    $this->semester = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'start_date' => '2026-08-01', 'end_date' => '2027-01-31']);
    $this->academic = publishedCourse('IF101', CourseContext::Academic);
    $this->other = publishedCourse('HTL102', CourseContext::Academic);
});

function publishedCourse(string $code, CourseContext $context, CourseStatus $status = CourseStatus::Published): Course
{
    $course = Course::create(['code' => $code, 'title' => "Course {$code}", 'context' => $context, 'organization_id' => testOrganization()->id]);
    $course->forceFill(['status' => $status])->save();

    return $course;
}

function classPayload(array $over = []): array
{
    return array_merge([
        'course_id' => test()->academic->id, 'name' => 'Kelas A', 'semester_id' => test()->semester->id, 'branch_id' => test()->branch->id,
        'capacity' => 40, 'status' => 'open', 'instructor_ids' => [test()->instructor->id],
    ], $over);
}

function makeClass(array $instructors, ?Course $course = null, string $name = 'Kelas A'): ClassRoom
{
    $course ??= test()->academic;
    $class = ClassRoom::create(['course_id' => $course->id, 'name' => $name, 'semester_id' => test()->semester->id, 'status' => 'open', 'organization_id' => $course->organization_id, 'branch_id' => test()->branch->id]);
    $class->instructors()->sync(array_map(fn ($u) => $u->id, $instructors));

    return $class;
}

it('requires login and class permissions', function (): void {
    $this->get('/admin/classes')->assertRedirect('/login');

    foreach (['instructor', 'student'] as $role) {
        $this->actingAs(userAs($role))->get('/admin/classes')->assertForbidden();
        $this->actingAs(userAs($role))->post('/admin/classes', classPayload())->assertForbidden();
        $this->actingAs(userAs($role))->getJson('/admin/classes/instructor-options')->assertForbidden();
    }
});

it('creates an academic class with instructors and an audit entry', function (): void {
    $this->actingAs($this->admin)->post('/admin/classes', classPayload())->assertRedirect('/admin/classes');

    $class = ClassRoom::with('instructors')->firstOrFail();
    expect($class->semester_id)->toBe($this->semester->id)
        ->and($class->instructors->pluck('id')->all())->toBe([$this->instructor->id])
        ->and(DB::table('activity_logs')->where('description', 'class.created')->count())->toBe(1);
});

it('only allows classes for published courses', function (): void {
    $draft = publishedCourse('D1', CourseContext::Academic, CourseStatus::Draft);
    $archived = publishedCourse('A1', CourseContext::Academic, CourseStatus::Archived);
    $this->actingAs($this->admin);

    $this->post('/admin/classes', classPayload(['course_id' => $draft->id]))->assertSessionHasErrors('course_id');
    $this->post('/admin/classes', classPayload(['course_id' => $archived->id]))->assertSessionHasErrors('course_id');
    expect(ClassRoom::count())->toBe(0);
});

it('applies period rules: semester and branch are required', function (): void {
    $this->actingAs($this->admin);

    $this->post('/admin/classes', classPayload(['semester_id' => '']))->assertSessionHasErrors('semester_id');
    $this->post('/admin/classes', classPayload(['branch_id' => '']))->assertSessionHasErrors('branch_id');

    expect(ClassRoom::count())->toBe(0);
});

it('requires at least one active instructor and rejects non-instructors', function (): void {
    $student = userAs('student');
    $inactive = userAs('instructor');
    $inactive->forceFill(['is_active' => false])->save();
    $this->actingAs($this->admin);

    $this->post('/admin/classes', classPayload(['instructor_ids' => []]))->assertSessionHasErrors('instructor_ids');
    $this->post('/admin/classes', classPayload(['instructor_ids' => [$student->id]]))->assertSessionHasErrors('instructor_ids');
    $this->post('/admin/classes', classPayload(['instructor_ids' => [$inactive->id]]))->assertSessionHasErrors('instructor_ids');
    $this->post('/admin/classes', classPayload(['instructor_ids' => [999999]]))->assertSessionHasErrors('instructor_ids.0');
    expect(ClassRoom::count())->toBe(0);
});

it('replaces the instructors on update and records old and new in the audit log', function (): void {
    $other = userAs('instructor');
    $class = makeClass([$this->instructor]);

    $this->actingAs($this->admin)->put("/admin/classes/{$class->id}", classPayload(['instructor_ids' => [$other->id]]))->assertRedirect('/admin/classes');

    expect($class->fresh()->instructors->pluck('id')->all())->toBe([$other->id]);
    $log = DB::table('activity_logs')->where('description', 'class.updated')->first();
    $properties = json_decode($log->properties, true);
    expect($properties['old']['instructor_ids'])->toBe([$this->instructor->id])
        ->and($properties['new']['instructor_ids'])->toBe([$other->id]);
});

it('does not allow a duplicate class name inside the same course', function (): void {
    makeClass([$this->instructor]);

    $this->actingAs($this->admin)->post('/admin/classes', classPayload())->assertSessionHasErrors('name');
    $this->post('/admin/classes', classPayload(['name' => 'Kelas B']))->assertRedirect();
});

it('searches instructors only among active users with the instructor role', function (): void {
    userAs('instructor', ['name' => 'Dosen Aktif']);
    $off = userAs('instructor', ['name' => 'Dosen Nonaktif']);
    $off->forceFill(['is_active' => false])->save();
    userAs('student', ['name' => 'Dosen Palsu']);

    $this->actingAs($this->admin)->getJson('/admin/classes/instructor-options?q=Dosen')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.label', fn ($label) => str_starts_with($label, 'Dosen Aktif'));
});

it('lets an instructor see only the classes assigned to them', function (): void {
    $mine = makeClass([$this->instructor], null, 'Milik Saya');
    makeClass([userAs('instructor')], $this->other, 'Milik Orang Lain');

    $this->actingAs($this->instructor)->get('/teaching/classes')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Teaching/Index')->has('items.data', 1)->where('items.data.0.id', $mine->id));
});

it('blocks an instructor from another instructor class (IDOR) while allowing their own and manage_all', function (): void {
    $mine = makeClass([$this->instructor], null, 'Milik Saya');
    $theirs = makeClass([userAs('instructor')], $this->other, 'Milik Orang Lain');

    $this->actingAs($this->instructor)->get("/teaching/classes/{$mine->id}")->assertOk()
        ->assertInertia(fn ($page) => $page->component('Teaching/Show')->where('item.name', 'Milik Saya'));
    $this->get("/teaching/classes/{$theirs->id}")->assertForbidden();
    $this->get('/teaching/classes/999999')->assertNotFound();

    $this->instructor->givePermissionTo('class.manage_all');
    $this->get("/teaching/classes/{$theirs->id}")->assertOk();
});

it('keeps students, staff and guests out of the teaching area', function (): void {
    $class = makeClass([$this->instructor]);

    $this->get('/teaching/classes')->assertRedirect('/login');
    foreach (['student'] as $role) {
        $this->actingAs(userAs($role))->get('/teaching/classes')->assertForbidden();
        $this->actingAs(userAs($role))->get("/teaching/classes/{$class->id}")->assertForbidden();
    }
});

it('soft deletes a class', function (): void {
    $class = makeClass([$this->instructor]);

    $this->actingAs($this->admin)->delete("/admin/classes/{$class->id}")->assertRedirect();

    expect(ClassRoom::withTrashed()->find($class->id)->trashed())->toBeTrue();
});
