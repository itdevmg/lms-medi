<?php

declare(strict_types=1);

use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Cohort\Models\Cohort;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Curriculum\Models\CurriculumItem;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Organization\Enums\Degree;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Organization\Models\StudyProgram;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();

    $this->prodi = StudyProgram::create(['organization_id' => $this->org->id, 'code' => 'PHT', 'name' => 'D3 Perhotelan', 'degree' => Degree::D3]);
    $this->course2 = enrCourse('PHT102', CourseContext::Academic);
});

use App\Models\User;

function prodiStudent($branch = null, int $year = 2026, ?StudyProgram $program = null): User
{
    $user = userAs('student');
    StudentProfile::create(['user_id' => $user->id, 'nim' => 'N'.$user->id, 'study_program_id' => ($program ?? test()->prodi)->id, 'cohort_year' => $year, 'organization_id' => test()->org->id, 'branch_id' => ($branch ?? test()->dps)->id]);

    return $user;
}

function package(): void
{
    foreach ([test()->course, test()->course2] as $course) {
        CurriculumItem::create(['study_program_id' => test()->prodi->id, 'semester_id' => test()->semester->id, 'course_id' => $course->id, 'organization_id' => test()->org->id]);
    }
}

// --- Paket matkul (admin pusat) ---

it('lets central admin set the course package and keeps branch admins out', function (): void {
    $payload = ['study_program_id' => $this->prodi->id, 'semester_id' => $this->semester->id, 'course_id' => $this->course->id];

    $this->actingAs($this->adminDps)->post('/admin/curriculum', $payload)->assertForbidden();
    $this->actingAs($this->admin)->post('/admin/curriculum', $payload)->assertRedirect('/admin/curriculum')->assertSessionHasNoErrors();
    $this->post('/admin/curriculum', $payload)->assertSessionHasErrors('course_id'); // ganda

    expect(CurriculumItem::count())->toBe(1)->and(CurriculumItem::first()->organization_id)->toBe($this->org->id);

    $this->actingAs($this->adminDps)->get('/admin/curriculum')->assertOk(); // admin cabang boleh melihat
});

// --- Rombongan ---

it('creates a cohort for the own branch with an automatic name, rejecting duplicates and other branches', function (): void {
    $payload = ['study_program_id' => $this->prodi->id, 'cohort_year' => 2026, 'branch_id' => $this->dps->id, 'name' => ''];

    $this->actingAs($this->adminDps)->post('/admin/cohorts', $payload)->assertRedirect('/admin/cohorts')->assertSessionHasNoErrors();
    expect(Cohort::firstOrFail()->name)->toBe('D3 Perhotelan 2026 — Cabang DPS')->and(Cohort::first()->organization_id)->toBe($this->org->id);

    $this->post('/admin/cohorts', $payload)->assertSessionHasErrors('cohort_year');
    $this->post('/admin/cohorts', ['branch_id' => $this->ubd->id] + $payload)->assertNotFound(); // cabang lain tidak terlihat oleh Admin Cabang DPS
    expect(Cohort::count())->toBe(1);
});

// --- Daftar ulang ---

it('provisions a cohort: one class per package course and enrolls exactly the cohort members', function (): void {
    package();
    $mine = [prodiStudent(), prodiStudent()];
    prodiStudent(year: 2025);            // angkatan lain
    prodiStudent($this->ubd);            // cabang lain
    $this->actingAs($this->adminDps)->post('/admin/cohorts', ['study_program_id' => $this->prodi->id, 'cohort_year' => 2026, 'branch_id' => $this->dps->id]);
    $cohort = Cohort::firstOrFail();

    $this->get("/admin/cohorts/{$cohort->id}/provision?semester_id={$this->semester->id}")->assertOk()->assertInertia(fn ($page) => $page
        ->component('Cohort/Provision')->where('preview.members', 2)->has('preview.courses', 2)->where('preview.courses.0.class_exists', false));

    $this->post("/admin/cohorts/{$cohort->id}/provision", ['semester_id' => $this->semester->id])->assertSessionHasNoErrors();

    $classes = ClassRoom::where('cohort_id', $cohort->id)->get();
    expect($classes)->toHaveCount(2)->and($classes->every(fn ($c) => $c->branch_id === $this->dps->id && $c->semester_id === $this->semester->id))->toBeTrue()
        ->and(Enrollment::count())->toBe(4)
        ->and(Enrollment::whereIn('user_id', array_map(fn ($u) => $u->id, $mine))->where('status', 'active')->count())->toBe(4)
        ->and(DB::table('activity_logs')->where('description', 'cohort.provisioned')->count())->toBe(1);
});

it('is idempotent and picks up students who joined the cohort later', function (): void {
    package();
    prodiStudent();
    $this->actingAs($this->adminDps)->post('/admin/cohorts', ['study_program_id' => $this->prodi->id, 'cohort_year' => 2026, 'branch_id' => $this->dps->id]);
    $cohort = Cohort::firstOrFail();
    $url = "/admin/cohorts/{$cohort->id}/provision";

    $this->post($url, ['semester_id' => $this->semester->id]);
    $this->post($url, ['semester_id' => $this->semester->id]);
    expect(ClassRoom::where('cohort_id', $cohort->id)->count())->toBe(2)->and(Enrollment::count())->toBe(2);

    prodiStudent();
    $this->post($url, ['semester_id' => $this->semester->id]);
    expect(ClassRoom::where('cohort_id', $cohort->id)->count())->toBe(2)->and(Enrollment::count())->toBe(4);

    // pendaftaran lama yang dikeluarkan tidak dipulihkan secara diam-diam? (Dropped → diaktifkan kembali oleh daftar ulang)
    Enrollment::query()->first()->forceFill(['status' => 'dropped'])->save();
    $this->post($url, ['semester_id' => $this->semester->id]);
    expect(Enrollment::where('status', 'active')->count())->toBe(4);
});

it('keeps cohort and provisioning to the right people', function (): void {
    package();
    $this->actingAs($this->adminDps)->post('/admin/cohorts', ['study_program_id' => $this->prodi->id, 'cohort_year' => 2026, 'branch_id' => $this->dps->id]);
    $cohort = Cohort::firstOrFail();
    $adminUbd = scopeTo(userAs('admin_branch'), $this->org, $this->ubd);
    $student = prodiStudent();

    $this->actingAs($adminUbd)->get("/admin/cohorts/{$cohort->id}/provision")->assertNotFound();
    $this->post("/admin/cohorts/{$cohort->id}/provision", ['semester_id' => $this->semester->id])->assertNotFound();
    $this->get('/admin/cohorts')->assertInertia(fn ($page) => $page->where('items.total', 0));
    $this->actingAs($student)->get('/admin/cohorts')->assertForbidden();
    $this->post("/admin/cohorts/{$cohort->id}/provision", ['semester_id' => $this->semester->id])->assertForbidden();
    $this->actingAs($this->teacher)->get('/admin/cohorts')->assertForbidden();
    expect(Enrollment::count())->toBe(0);
});

it('refuses to delete a cohort that already has classes', function (): void {
    package();
    $this->actingAs($this->adminDps)->post('/admin/cohorts', ['study_program_id' => $this->prodi->id, 'cohort_year' => 2026, 'branch_id' => $this->dps->id]);
    $cohort = Cohort::firstOrFail();
    $this->post("/admin/cohorts/{$cohort->id}/provision", ['semester_id' => $this->semester->id]);

    $this->delete("/admin/cohorts/{$cohort->id}")->assertSessionHasErrors('record');
    expect(Cohort::count())->toBe(1);
});
