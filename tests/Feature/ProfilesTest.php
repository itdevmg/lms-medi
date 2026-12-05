<?php

declare(strict_types=1);

use App\Modules\Organization\Models\InstructorProfile;
use App\Modules\Organization\Models\StudentProfile;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    $this->admin = userAs('super_admin');
    $this->s = makeStructure();
    $this->branch = testBranch($this->s['organization']);
});

it('creates a student profile only for a student user and keeps users separate from domain data', function (): void {
    $student = userAs('student');
    $instructor = userAs('instructor');
    $payload = fn ($user) => ['user_id' => $user->id, 'nim' => '2026001', 'study_program_id' => $this->s['program']->id, 'cohort_year' => 2026, 'branch_id' => $this->branch->id];

    $this->actingAs($this->admin)->post('/admin/organization/student-profiles', $payload($instructor))->assertSessionHasErrors('user_id');
    $this->post('/admin/organization/student-profiles', $payload($student))->assertRedirect('/admin/organization/student-profiles');

    expect(StudentProfile::where('user_id', $student->id)->value('nim'))->toBe('2026001');
    // duplikat pengguna & NIM ditolak
    $this->post('/admin/organization/student-profiles', $payload($student))->assertSessionHasErrors(['user_id', 'nim']);
});

it('rejects an invalid cohort year and unknown study program', function (): void {
    $student = userAs('student');

    $this->actingAs($this->admin)->post('/admin/organization/student-profiles', [
        'user_id' => $student->id, 'nim' => 'A1', 'study_program_id' => 9999, 'cohort_year' => 1800, 'branch_id' => $this->branch->id,
    ])->assertSessionHasErrors(['study_program_id', 'cohort_year']);
});

it('does not allow moving a student profile to another user', function (): void {
    $student = userAs('student');
    $other = userAs('student');
    $profile = StudentProfile::create(['user_id' => $student->id, 'nim' => '1', 'study_program_id' => $this->s['program']->id, 'cohort_year' => 2025, 'organization_id' => $this->s['organization']->id, 'branch_id' => $this->branch->id]);

    $this->actingAs($this->admin)->put("/admin/organization/student-profiles/{$profile->id}", [
        'user_id' => $other->id, 'nim' => '1', 'study_program_id' => $this->s['program']->id, 'cohort_year' => 2025, 'branch_id' => $this->branch->id,
    ])->assertSessionHasErrors('user_id');

    $this->put("/admin/organization/student-profiles/{$profile->id}", [
        'nim' => '1', 'study_program_id' => $this->s['program']->id, 'cohort_year' => 2024, 'branch_id' => $this->branch->id,
    ])->assertRedirect();
    expect($profile->fresh()->cohort_year)->toBe(2024)->and($profile->fresh()->user_id)->toBe($student->id);
});

it('only allows instructors to hold a lecturer profile, bound to the organization (not a branch)', function (): void {
    $adminBranch = userAs('admin_branch');
    $lecturer = userAs('instructor');
    $student = userAs('student');
    $org = $this->s['organization']->id;
    $this->actingAs($this->admin);

    $this->post('/admin/organization/instructor-profiles', ['user_id' => $adminBranch->id, 'employee_number' => 'P1', 'organization_id' => $org])
        ->assertSessionHasErrors('user_id');
    $this->post('/admin/organization/instructor-profiles', ['user_id' => $student->id, 'employee_number' => 'P3', 'organization_id' => $org])
        ->assertSessionHasErrors('user_id');
    $this->post('/admin/organization/instructor-profiles', ['user_id' => $lecturer->id, 'employee_number' => 'P2', 'organization_id' => 99999])
        ->assertSessionHasErrors('organization_id');

    // cabang yang dikirim diabaikan: dosen terikat ke organisasi
    $this->post('/admin/organization/instructor-profiles', ['user_id' => $lecturer->id, 'employee_number' => 'P2', 'organization_id' => $org, 'branch_id' => $this->branch->id])->assertRedirect();

    $profile = InstructorProfile::firstOrFail();
    expect(InstructorProfile::count())->toBe(1)
        ->and($profile->organization_id)->toBe($org)
        ->and($profile->branch_id)->toBeNull();
});

it('blocks deleting a study program that still has student profiles', function (): void {
    StudentProfile::create(['user_id' => userAs('student')->id, 'nim' => '9', 'study_program_id' => $this->s['program']->id, 'cohort_year' => 2025, 'organization_id' => $this->s['organization']->id, 'branch_id' => $this->branch->id]);

    $this->actingAs($this->admin)->delete("/admin/organization/study-programs/{$this->s['program']->id}")->assertSessionHasErrors('record');
});

it('offers only eligible active users without a profile through the remote lookup', function (): void {
    $free = userAs('student', ['name' => 'Budi Bebas']);
    $taken = userAs('student', ['name' => 'Budi Terpakai']);
    StudentProfile::create(['user_id' => $taken->id, 'nim' => '5', 'study_program_id' => $this->s['program']->id, 'cohort_year' => 2025, 'organization_id' => $this->s['organization']->id, 'branch_id' => $this->branch->id]);
    $inactive = userAs('student', ['name' => 'Budi Nonaktif']);
    $inactive->forceFill(['is_active' => false])->save();
    userAs('instructor', ['name' => 'Budi Dosen']);

    $this->actingAs($this->admin)->getJson('/admin/organization/profile-user-options?kind=student&q=Budi')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.value', (string) $free->id)
        ->assertJsonPath('has_more', false);

    $this->getJson('/admin/organization/profile-user-options?kind=bogus')->assertStatus(422);
    $this->actingAs(userAs('student'))->getJson('/admin/organization/profile-user-options?kind=student')->assertForbidden();
});
