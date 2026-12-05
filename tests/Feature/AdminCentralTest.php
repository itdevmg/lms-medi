<?php

declare(strict_types=1);

use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Models\Course;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Role\Enums\BuiltInRole;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();

    // Admin Pusat: cakupan seluruh cabang pada organisasi kampus (cabang kosong).
    $this->central = scopeTo(userAs('admin_central'), $this->org, null);
    $this->adminUbd = scopeTo(userAs('admin_branch'), $this->org, $this->ubd);
});

it('is a protected built-in role without system-level permissions', function (): void {
    $role = Role::findByName('admin_central');

    expect(BuiltInRole::isBuiltIn('admin_central'))->toBeTrue()
        ->and(BuiltInRole::AdminCentral->label())->toBe('Admin Pusat')
        ->and($role->hasPermissionTo('course.template'))->toBeTrue()
        ->and($role->hasPermissionTo('class.manage_all'))->toBeTrue()
        ->and($role->hasPermissionTo('cohort.provision'))->toBeTrue()
        ->and($role->hasPermissionTo('organization.cross_branch'))->toBeFalse()
        ->and($role->hasPermissionTo('organization.scope'))->toBeFalse()
        ->and($role->hasPermissionTo('role.view'))->toBeFalse()
        ->and($role->hasPermissionTo('user.view'))->toBeFalse();

    $this->actingAs(userAs('super_admin'))->delete("/admin/roles/{$role->id}")->assertSessionHasErrors('role');
});

it('keeps system administration (roles, users, scopes) out of reach', function (): void {
    $this->actingAs($this->central);

    $this->get('/admin/roles')->assertForbidden();
    $this->get('/admin/users')->assertForbidden();
    $this->get('/admin/organization/user-scopes')->assertForbidden();
    $this->post('/admin/organization/branches', ['organization_id' => $this->org->id, 'code' => 'X', 'name' => 'X'])->assertForbidden();
});

it('manages courses and templates across the whole organization', function (): void {
    $this->actingAs($this->central);

    $this->post('/admin/courses', [
        'code' => 'NEW101', 'title' => 'Matkul Baru', 'context' => 'academic', 'category_id' => '', 'organization_id' => $this->org->id, 'is_template' => true,
    ])->assertSessionHasNoErrors();

    expect(Course::where('code', 'NEW101')->value('is_template'))->toBeTrue();
    $this->get('/admin/courses')->assertOk();
    $this->get("/learning/courses/{$this->course->id}")->assertOk();
});

it('opens classes in any branch, assigns instructors, and enrolls students there', function (): void {
    $this->actingAs($this->central);
    $student = enrStudent($this->ubd);

    foreach ([$this->dps, $this->ubd] as $branch) {
        $this->post('/admin/classes', [
            'course_id' => $this->course->id, 'name' => "Kelas {$branch->code}", 'semester_id' => $this->semester->id, 'branch_id' => $branch->id,
            'capacity' => 30, 'status' => 'open', 'instructor_ids' => [$this->teacher->id],
        ])->assertSessionHasNoErrors();
    }

    $ubdClass = ClassRoom::where('name', 'Kelas UBD')->firstOrFail();
    $this->post('/admin/enrollments', ['class_id' => $ubdClass->id, 'user_ids' => [$student->id]])->assertSessionHasNoErrors();

    expect(ClassRoom::where('name', 'like', 'Kelas %')->count())->toBeGreaterThanOrEqual(2)
        ->and(Enrollment::where('class_id', $ubdClass->id)->where('user_id', $student->id)->exists())->toBeTrue();
});

it('differs from a branch admin: sees every branch, while the branch admin stays in its own', function (): void {
    $ubdClass = enrClass($this->course, 'Kelas Ubud', $this->ubd, [$this->teacher]);

    $this->actingAs($this->central)->get('/admin/classes')
        ->assertInertia(fn ($page) => $page->has('items.data', 2));

    $this->actingAs($this->adminUbd)->get('/admin/classes')
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.id', $ubdClass->id));
    $this->actingAs($this->adminDps)->get('/admin/classes')
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.id', $this->class->id));
});

it('cannot see or change another organization (negative cross-organization access)', function (): void {
    $otherOrg = testOrganization('ORG2');
    $foreign = Course::create(['code' => 'FOR101', 'title' => 'Asing', 'context' => 'academic', 'organization_id' => $otherOrg->id]);

    $this->actingAs($this->central);

    $this->get('/admin/courses')->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.code', 'HSK101'));
    $this->put("/admin/courses/{$foreign->id}", ['code' => 'FOR101', 'title' => 'Dibajak', 'context' => 'academic', 'category_id' => '', 'organization_id' => $otherOrg->id])
        ->assertNotFound();
    expect($foreign->fresh()->title)->toBe('Asing');
});

it('has no access to student-only or instructor-only pages', function (): void {
    $this->actingAs($this->central);

    $this->get('/my/courses')->assertForbidden();
    $this->get('/teaching/classes')->assertForbidden();
});
