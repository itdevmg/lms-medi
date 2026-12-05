<?php

declare(strict_types=1);

use App\Modules\Organization\Models\InstructorProfile;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();

    // Dosen terikat ke organisasi (profil tanpa cabang), bukan ke satu cabang.
    $this->lecturer = userAs('instructor');
    InstructorProfile::create(['user_id' => $this->lecturer->id, 'employee_number' => 'D-001', 'organization_id' => $this->org->id, 'branch_id' => null]);

    $this->kra = testBranch($this->org, 'KRA');
    $this->dpsClass = enrClass($this->course, 'Kelas DPS', $this->dps, [$this->lecturer]);
    $this->ubdClass = enrClass($this->course, 'Kelas UBD', $this->ubd, [$this->lecturer]);
    $this->otherClass = enrClass($this->course, 'Kelas KRA (dosen lain)', $this->kra, [$this->teacher]);
});

it('lets one organization-bound lecturer teach classes in several branches', function (): void {
    $ids = collect($this->actingAs($this->lecturer)->get('/teaching/classes')->assertOk()->viewData('page')['props']['items']['data'])->pluck('id');

    expect($ids->all())->toContain($this->dpsClass->id, $this->ubdClass->id)
        ->and($ids->all())->not->toContain($this->otherClass->id);
});

it('keeps a multi-branch lecturer out of classes they are not assigned to', function (): void {
    $this->actingAs($this->lecturer);

    $this->get("/teaching/classes/{$this->dpsClass->id}")->assertOk();
    $this->get("/teaching/classes/{$this->ubdClass->id}")->assertOk();
    $this->get("/teaching/classes/{$this->otherClass->id}")->assertForbidden();
    $this->post('/admin/enrollments', ['class_id' => $this->otherClass->id, 'user_ids' => [enrStudent($this->kra)->id]])->assertForbidden();
});

it('lets a branch admin assign an organization-bound lecturer to a class of their branch', function (): void {
    $this->actingAs($this->adminDps);

    $this->getJson('/admin/classes/instructor-options?q=')->assertOk()
        ->assertJsonFragment(['value' => (string) $this->lecturer->id]);

    $this->put("/admin/classes/{$this->dpsClass->id}", [
        'course_id' => $this->course->id, 'name' => 'Kelas DPS', 'semester_id' => $this->semester->id, 'branch_id' => $this->dps->id,
        'capacity' => '', 'status' => 'open', 'instructor_ids' => [$this->lecturer->id, $this->teacher->id],
    ])->assertSessionHasNoErrors();

    expect($this->dpsClass->fresh()->instructors()->count())->toBe(2);
});
