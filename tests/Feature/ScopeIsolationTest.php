<?php

declare(strict_types=1);

use App\Core\Scope\AccessScope;
use App\Core\Scope\ScopeContext;
use App\Models\User;
use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Models\Course;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Organization\Models\UserScope;
use App\Modules\Role\Enums\BuiltInRole;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $GLOBALS['isoInstructors'] = [];
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);

    $this->orgA = testOrganization('ORGA');
    $this->orgB = testOrganization('ORGB');
    $this->a1 = testBranch($this->orgA, 'A1');
    $this->a2 = testBranch($this->orgA, 'A2');
    $this->b1 = testBranch($this->orgB, 'B1');

    $year = AcademicYear::create(['name' => '2026/2027', 'start_date' => '2026-08-01', 'end_date' => '2027-07-31']);
    $this->semester = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'start_date' => '2026-08-01', 'end_date' => '2027-01-31']);

    $this->courseA = isoCourse('CA', $this->orgA);
    $this->courseB = isoCourse('CB', $this->orgB);
    $this->classA1 = isoClass($this->courseA, $this->a1, 'Kelas A1');
    $this->classA2 = isoClass($this->courseA, $this->a2, 'Kelas A2');
    $this->classB1 = isoClass($this->courseB, $this->b1, 'Kelas B1');

    $this->adminA1 = scopeTo(userAs('admin_branch'), $this->orgA, $this->a1);
});

function isoCourse(string $code, Organization $org): Course
{
    $course = Course::create(['code' => $code, 'title' => "Course {$code}", 'context' => CourseContext::Academic, 'organization_id' => $org->id]);
    $course->forceFill(['status' => CourseStatus::Published])->save();

    return $course;
}

/** Instructor dengan cakupan (organisasi, cabang) tertentu; satu per kombinasi selama satu test. */
function isoInstructor(int $organizationId, ?Branch $branch): User
{
    $key = $organizationId.'|'.($branch?->id ?? 'all');

    if (! isset($GLOBALS['isoInstructors'][$key])) {
        $user = userAs('instructor');
        UserScope::create(['user_id' => $user->id, 'organization_id' => $organizationId, 'branch_id' => $branch?->id]);
        $GLOBALS['isoInstructors'][$key] = $user;
    }

    return $GLOBALS['isoInstructors'][$key];
}

function isoClass(Course $course, ?Branch $branch, string $name): ClassRoom
{
    $class = ClassRoom::create(['course_id' => $course->id, 'name' => $name, 'semester_id' => test()->semester->id, 'status' => 'open', 'organization_id' => $course->organization_id, 'branch_id' => $branch?->id]);
    $class->instructors()->sync([isoInstructor($course->organization_id, $branch)->id]);

    return $class;
}

/** Payload class valid untuk course/cabang tertentu, dengan instructor yang berada dalam cakupan cabang itu. */
function isoPayload(Course $course, ?Branch $branch, array $over = []): array
{
    return array_merge([
        'course_id' => $course->id, 'name' => 'Baru '.uniqid(), 'semester_id' => test()->semester->id, 'branch_id' => $branch?->id,
        'capacity' => 30, 'status' => 'open', 'instructor_ids' => [isoInstructor($course->organization_id, $branch)->id],
    ], $over);
}

function classIds($response): array
{
    return collect($response->viewData('page')['props']['items']['data'])->pluck('id')->sort()->values()->all();
}

// ---------------------------------------------------------------- semantik AccessScope

it('applies read and write semantics: org-wide data is readable by the org but only editable by a covering scope', function (): void {
    $branchAdmin = new AccessScope(false, [[1, 10]]);
    $orgAdmin = new AccessScope(false, [[1, null]]);
    $central = new AccessScope(true, []);

    expect($branchAdmin->canRead(1, 10))->toBeTrue()
        ->and($branchAdmin->canRead(1, 11))->toBeFalse()      // cabang lain
        ->and($branchAdmin->canRead(1, null))->toBeTrue()     // data tanpa cabang pada organisasinya: boleh dibaca
        ->and($branchAdmin->covers(1, null))->toBeFalse()     // ...tetapi tidak boleh diubah
        ->and($branchAdmin->canRead(2, null))->toBeFalse()    // organisasi lain
        ->and($orgAdmin->covers(1, 11))->toBeTrue()
        ->and($orgAdmin->covers(1, null))->toBeTrue()
        ->and($orgAdmin->covers(2, 10))->toBeFalse()
        ->and($central->covers(99, 99))->toBeTrue()
        ->and($central->coversOwn(99, 99))->toBeFalse()       // pusat tanpa cakupan sendiri: akses = lintas cabang
        ->and((new AccessScope(false, []))->canRead(1, 10))->toBeFalse(); // tanpa cakupan: tidak ada akses
});

// ---------------------------------------------------------------- pembacaan terisolasi

it('lets a branch admin see only the classes of their own branch', function (): void {
    $this->actingAs($this->adminA1);

    $ids = classIds($this->get('/admin/classes')->assertOk());
    expect($ids)->toBe([$this->classA1->id]);

    $this->get("/admin/classes/{$this->classA2->id}/edit")->assertNotFound();   // cabang lain, organisasi sama
    $this->get("/admin/classes/{$this->classB1->id}/edit")->assertNotFound();   // organisasi lain
    $this->get("/admin/classes/{$this->classA1->id}/edit")->assertOk();
});

it('gives an org-level admin every branch of their organization but nothing of another organization', function (): void {
    $adminUnit = scopeTo(userAs('admin_branch'), $this->orgA, null);

    $ids = classIds($this->actingAs($adminUnit)->get('/admin/classes')->assertOk());

    expect($ids)->toBe(collect([$this->classA1->id, $this->classA2->id])->sort()->values()->all());
});

it('denies everything by default to a user without any scope', function (): void {
    $user = userAs('admin_branch');

    expect(classIds($this->actingAs($user)->get('/admin/classes')->assertOk()))->toBe([]);
    $this->get("/admin/classes/{$this->classA1->id}/edit")->assertNotFound();
});

it('lets the super admin see every organization and branch', function (): void {
    $ids = classIds($this->actingAs(userAs('super_admin'))->get('/admin/classes')->assertOk());

    expect($ids)->toHaveCount(3);
});

it('hides courses of another organization from a scoped user (negative cross-organization access)', function (): void {
    $user = userAs('admin_branch');
    $user->givePermissionTo('course.update');
    scopeTo($user, $this->orgA, $this->a1);

    $this->actingAs($user)->get('/admin/courses')->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.code', 'CA'));
    $this->get("/admin/courses/{$this->courseB->id}/edit")->assertNotFound();
    $this->put("/admin/courses/{$this->courseB->id}", ['code' => 'CB', 'title' => 'X', 'context' => 'academic', 'organization_id' => $this->orgB->id, 'branch_id' => ''])->assertNotFound();
});

it('does not expose another organization through the organization master lists', function (): void {
    $this->actingAs($this->adminA1)->get('/admin/organization/organizations')
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.code', 'ORGA'));
    $this->get('/admin/organization/branches')
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.code', 'A1'));
});

// ---------------------------------------------------------------- penulisan terisolasi

it('lets a branch admin create a class only inside their branch', function (): void {
    $this->actingAs($this->adminA1);

    $this->post('/admin/classes', isoPayload($this->courseA, $this->a2))->assertSessionHasErrors('branch_id');   // cabang lain
    $this->post('/admin/classes', isoPayload($this->courseA, null, ['name' => 'Tanpa cabang']))->assertSessionHasErrors('branch_id'); // Academic wajib cabang
    $this->post('/admin/classes', isoPayload($this->courseB, $this->b1))->assertNotFound();                      // course organisasi lain tidak terlihat
    $this->post('/admin/classes', isoPayload($this->courseA, $this->a1))->assertRedirect('/admin/classes');

    expect(ClassRoom::withoutGlobalScopes()->where('branch_id', $this->a1->id)->count())->toBe(2);
});

it('rejects a branch that does not belong to the course organization', function (): void {
    $this->actingAs(userAs('super_admin'))->post('/admin/classes', isoPayload($this->courseA, $this->b1))->assertSessionHasErrors('branch_id');
});

it('derives the class organization from its course and ignores one sent by the client', function (): void {
    $this->actingAs(userAs('super_admin'))->post('/admin/classes', isoPayload($this->courseA, $this->a1, ['name' => 'Aman', 'organization_id' => $this->orgB->id]))->assertRedirect();

    expect(ClassRoom::withoutGlobalScopes()->where('name', 'Aman')->value('organization_id'))->toBe($this->orgA->id);
});

it('blocks a branch admin from changing or deleting a class outside their branch', function (): void {
    $this->actingAs($this->adminA1);

    $this->put("/admin/classes/{$this->classA2->id}", isoPayload($this->courseA, $this->a2))->assertNotFound();
    $this->delete("/admin/classes/{$this->classA2->id}")->assertNotFound();
    expect(ClassRoom::withoutGlobalScopes()->find($this->classA2->id))->not->toBeNull();
});

it('lets a branch admin read but not modify org-wide data (no branch)', function (): void {
    $orgWide = isoClass($this->courseA, null, 'Kelas Organisasi');

    $this->actingAs($this->adminA1);
    expect(classIds($this->get('/admin/classes')))->toContain($orgWide->id);                         // dapat dibaca
    $this->put("/admin/classes/{$orgWide->id}", isoPayload($this->courseA, null, ['name' => 'Ubah', 'semester_id' => '']))
        ->assertSessionHasErrors();                                                                  // tidak boleh diubah
    expect($orgWide->fresh()->name)->toBe('Kelas Organisasi');
});

it('does not let a branch admin assign instructors outside their scope', function (): void {
    $foreign = scopeTo(userAs('instructor'), $this->orgB, $this->b1);
    $this->actingAs($this->adminA1);

    $this->post('/admin/classes', isoPayload($this->courseA, $this->a1, ['instructor_ids' => [$foreign->id]]))->assertSessionHasErrors('instructor_ids');

    $options = $this->getJson('/admin/classes/instructor-options')->assertOk()->json('data');
    expect(collect($options)->pluck('value')->all())->not->toContain((string) $foreign->id)
        ->and(collect($options)->pluck('value')->all())->toContain((string) isoInstructor($this->orgA->id, $this->a1)->id);
});

// ---------------------------------------------------------------- audit lintas cabang

it('records cross-branch access by central roles in the audit log, but not access inside their own scope', function (): void {
    $central = userAs('super_admin');
    $this->actingAs($central);

    $this->get("/admin/classes/{$this->classA1->id}/edit")->assertOk();
    $this->put("/admin/classes/{$this->classA1->id}", isoPayload($this->courseA, $this->a1, ['name' => 'Diubah pusat']))->assertRedirect();

    $logs = DB::table('activity_logs')->where('description', 'scope.cross_branch_access')->get();
    expect($logs)->toHaveCount(2)
        ->and(json_decode($logs[0]->properties, true)['new'])->toMatchArray(['action' => 'view', 'entity' => 'class', 'organization_id' => $this->orgA->id, 'branch_id' => $this->a1->id]);

    // Pusat yang juga punya cakupan atas cabang itu: bukan akses lintas cabang.
    DB::table('activity_logs')->delete();
    $scoped = scopeTo(userAs('super_admin'), $this->orgA, $this->a1);
    $this->actingAs($scoped)->get("/admin/classes/{$this->classA1->id}/edit")->assertOk();
    expect(DB::table('activity_logs')->where('description', 'scope.cross_branch_access')->count())->toBe(0);
});

it('does not write an audit entry for plain list views', function (): void {
    $this->actingAs(userAs('super_admin'))->get('/admin/classes')->assertOk();

    expect(DB::table('activity_logs')->where('description', 'scope.cross_branch_access')->count())->toBe(0);
});

// ---------------------------------------------------------------- cabang dan cakupan

it('forbids a branch admin from managing branches and scopes (no permission)', function (): void {
    $this->actingAs($this->adminA1);

    $this->post('/admin/organization/branches', ['organization_id' => $this->orgA->id, 'code' => 'X', 'name' => 'X'])->assertForbidden();
    $this->get('/admin/organization/user-scopes')->assertForbidden();
    $this->post('/admin/organization/user-scopes', ['user_id' => $this->adminA1->id, 'organization_id' => $this->orgA->id])->assertForbidden();
});

it('manages branches with unique code per organization and blocks deleting a branch in use', function (): void {
    $this->actingAs(userAs('super_admin'));

    $this->post('/admin/organization/branches', ['organization_id' => $this->orgA->id, 'code' => 'A1', 'name' => 'Duplikat'])->assertSessionHasErrors('code');
    $this->post('/admin/organization/branches', ['organization_id' => $this->orgB->id, 'code' => 'A1', 'name' => 'Kode sama, organisasi lain'])->assertRedirect(); // unik per organisasi
    $this->post('/admin/organization/branches', ['organization_id' => 99999, 'code' => 'Z', 'name' => 'Z'])->assertSessionHasErrors('organization_id');

    $this->delete("/admin/organization/branches/{$this->a1->id}")->assertSessionHasErrors('record');   // dipakai class
    $free = testBranch($this->orgA, 'FREE');
    $this->delete("/admin/organization/branches/{$free->id}")->assertRedirect();
    expect(Branch::withTrashed()->find($free->id)->trashed())->toBeTrue();
});

it('assigns scopes with audit, rejects duplicates, and applies them immediately', function (): void {
    $super = userAs('super_admin');
    $target = userAs('admin_branch');
    $this->actingAs($target);
    expect(classIds($this->get('/admin/classes')))->toBe([]);

    $this->actingAs($super)->post('/admin/organization/user-scopes', ['user_id' => $target->id, 'organization_id' => $this->orgA->id, 'branch_id' => $this->a2->id])
        ->assertRedirect('/admin/organization/user-scopes');
    $this->post('/admin/organization/user-scopes', ['user_id' => $target->id, 'organization_id' => $this->orgA->id, 'branch_id' => $this->a2->id])->assertSessionHasErrors('user_id');
    $this->post('/admin/organization/user-scopes', ['user_id' => $target->id, 'organization_id' => $this->orgA->id, 'branch_id' => $this->b1->id])->assertSessionHasErrors('branch_id'); // cabang bukan milik organisasi

    expect(DB::table('activity_logs')->where('description', 'user_scope.created')->count())->toBe(1);

    app(ScopeContext::class)->flush();
    expect(classIds($this->actingAs($target)->get('/admin/classes')))->toBe([$this->classA2->id]);

    $scope = UserScope::where('user_id', $target->id)->firstOrFail();
    $this->actingAs($super)->delete("/admin/organization/user-scopes/{$scope->id}")->assertRedirect();
    expect(classIds($this->actingAs($target)->get('/admin/classes')))->toBe([]);
});

it('does not let a scope manager grant a scope wider than their own', function (): void {
    $manager = $this->adminA1;
    $manager->givePermissionTo('organization.scope');
    $target = userAs('admin_branch');
    $this->actingAs($manager);

    $this->post('/admin/organization/user-scopes', ['user_id' => $target->id, 'organization_id' => $this->orgA->id, 'branch_id' => $this->a2->id])->assertSessionHasErrors('branch_id');
    $this->post('/admin/organization/user-scopes', ['user_id' => $target->id, 'organization_id' => $this->orgA->id, 'branch_id' => ''])->assertSessionHasErrors('branch_id');   // seluruh organisasi
    $this->post('/admin/organization/user-scopes', ['user_id' => $target->id, 'organization_id' => $this->orgB->id, 'branch_id' => $this->b1->id])->assertSessionHasErrors('branch_id');
    $this->post('/admin/organization/user-scopes', ['user_id' => $target->id, 'organization_id' => $this->orgA->id, 'branch_id' => $this->a1->id])->assertRedirect();
});

it('lets a permission holder act as a central role via organization.cross_branch', function (): void {
    $user = userAs('admin_branch');
    $user->givePermissionTo('organization.cross_branch');

    expect(classIds($this->actingAs($user)->get('/admin/classes')))->toHaveCount(3);
});

// ---------------------------------------------------------------- profil & peran

it('scopes student profiles by organization and branch', function (): void {
    $s = makeStructure(); // organisasi 'UNI' sendiri
    $studentUser = userAs('student');
    StudentProfile::create([
        'user_id' => $studentUser->id, 'nim' => 'N1', 'study_program_id' => $s['program']->id, 'cohort_year' => 2026,
        'organization_id' => $s['organization']->id, 'branch_id' => null,
    ]);
    $viewer = userAs('admin_branch');
    $viewer->givePermissionTo('organization.view');

    scopeTo($viewer, $this->orgA, $this->a1);
    $this->actingAs($viewer)->get('/admin/organization/student-profiles')->assertInertia(fn ($page) => $page->has('items.data', 0));

    $super = userAs('super_admin');
    $this->actingAs($super)->get('/admin/organization/student-profiles')->assertInertia(fn ($page) => $page->has('items.data', 1));
});

it('knows the new built-in roles and protects them like the others', function (): void {
    foreach (['admin_branch'] as $role) {
        expect(BuiltInRole::isBuiltIn($role))->toBeTrue()
            ->and(Role::where('name', $role)->exists())->toBeTrue();
    }

    $role = Role::findByName('admin_branch');
    $this->actingAs(userAs('super_admin'))->delete("/admin/roles/{$role->id}")->assertSessionHasErrors('role');

    expect($role->hasPermissionTo('class.create'))->toBeTrue()
        ->and($role->hasPermissionTo('user.update'))->toBeFalse()          // belum ada user ber-cakupan
        ->and($role->hasPermissionTo('organization.cross_branch'))->toBeFalse();
});

it('keeps data readable when no user is logged in (system context: seeders, jobs)', function (): void {
    auth()->logout();

    expect(ClassRoom::query()->count())->toBe(3)->and(Course::query()->count())->toBe(2);
});
