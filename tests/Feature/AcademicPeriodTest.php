<?php

declare(strict_types=1);

use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    $this->admin = userAs('super_admin');
});

function makeYear(string $name, string $start, string $end): AcademicYear
{
    return AcademicYear::create(['name' => $name, 'start_date' => $start, 'end_date' => $end]);
}

it('requires login and the academic permission', function (): void {
    $this->get('/admin/academic/years')->assertRedirect('/login');
    $this->actingAs(userAs('student'))->get('/admin/academic/years')->assertForbidden();
    $this->actingAs(userAs('instructor'))->post('/admin/academic/years/1/activate')->assertForbidden();
});

it('validates year dates and rejects overlapping years', function (): void {
    makeYear('2025/2026', '2025-08-01', '2026-07-31');
    $this->actingAs($this->admin);

    $this->post('/admin/academic/years', ['name' => 'X', 'start_date' => '2026-09-01', 'end_date' => '2026-08-01'])->assertSessionHasErrors('end_date');
    $this->post('/admin/academic/years', ['name' => 'X', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31'])->assertSessionHasErrors('start_date');
    $this->post('/admin/academic/years', ['name' => '2025/2026', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31'])->assertSessionHasErrors('name');
    $this->post('/admin/academic/years', ['name' => '2026/2027', 'start_date' => '2026-08-01', 'end_date' => '2027-07-31'])->assertRedirect('/admin/academic/years');

    expect(AcademicYear::count())->toBe(2)->and(AcademicYear::where('name', '2026/2027')->value('is_active'))->toBeFalse();
});

it('keeps exactly one active year and deactivates semesters of the others', function (): void {
    $a = makeYear('2025/2026', '2025-08-01', '2026-07-31');
    $b = makeYear('2026/2027', '2026-08-01', '2027-07-31');
    $this->actingAs($this->admin);

    $this->post("/admin/academic/years/{$a->id}/activate")->assertRedirect();
    $semesterA = Semester::create(['academic_year_id' => $a->id, 'name' => 'Ganjil', 'start_date' => '2025-08-01', 'end_date' => '2026-01-31']);
    $this->post("/admin/academic/semesters/{$semesterA->id}/activate")->assertRedirect();
    expect($semesterA->fresh()->is_active)->toBeTrue();

    $this->post("/admin/academic/years/{$b->id}/activate")->assertRedirect();

    expect(AcademicYear::where('is_active', true)->pluck('name')->all())->toBe(['2026/2027'])
        ->and($semesterA->fresh()->is_active)->toBeFalse()
        ->and(DB::table('activity_logs')->where('description', 'academic_year.activated')->count())->toBe(2);
});

it('requires the parent year to be active before activating a semester, and only one semester is active', function (): void {
    $year = makeYear('2025/2026', '2025-08-01', '2026-07-31');
    $ganjil = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'start_date' => '2025-08-01', 'end_date' => '2026-01-31']);
    $genap = Semester::create(['academic_year_id' => $year->id, 'name' => 'Genap', 'start_date' => '2026-02-01', 'end_date' => '2026-07-31']);
    $this->actingAs($this->admin);

    $this->post("/admin/academic/semesters/{$ganjil->id}/activate")->assertSessionHasErrors('record');

    $this->post("/admin/academic/years/{$year->id}/activate");
    $this->post("/admin/academic/semesters/{$ganjil->id}/activate")->assertRedirect();
    $this->post("/admin/academic/semesters/{$genap->id}/activate")->assertRedirect();

    expect(Semester::where('is_active', true)->pluck('name')->all())->toBe(['Genap']);
});

it('keeps semesters inside their year and non-overlapping', function (): void {
    $year = makeYear('2025/2026', '2025-08-01', '2026-07-31');
    Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'start_date' => '2025-08-01', 'end_date' => '2026-01-31']);
    $this->actingAs($this->admin);
    $base = ['academic_year_id' => $year->id, 'name' => 'Genap'];

    $this->post('/admin/academic/semesters', $base + ['start_date' => '2026-02-01', 'end_date' => '2026-09-01'])->assertSessionHasErrors('start_date');
    $this->post('/admin/academic/semesters', $base + ['start_date' => '2026-01-15', 'end_date' => '2026-06-30'])->assertSessionHasErrors('start_date');
    $this->post('/admin/academic/semesters', ['name' => 'Ganjil'] + $base + ['start_date' => '2026-02-01', 'end_date' => '2026-06-30'])->assertSessionHasErrors('name');
    $this->post('/admin/academic/semesters', $base + ['start_date' => '2026-02-01', 'end_date' => '2026-07-31'])->assertRedirect();

    expect(Semester::count())->toBe(2);
});

it('does not shrink a year below its semesters', function (): void {
    $year = makeYear('2025/2026', '2025-08-01', '2026-07-31');
    Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'start_date' => '2025-08-01', 'end_date' => '2026-01-31']);

    $this->actingAs($this->admin)->put("/admin/academic/years/{$year->id}", ['name' => '2025/2026', 'start_date' => '2025-09-01', 'end_date' => '2026-07-31'])
        ->assertSessionHasErrors('start_date');
});

it('refuses to delete the active period or a year that has semesters, and soft deletes otherwise', function (): void {
    $active = makeYear('2025/2026', '2025-08-01', '2026-07-31');
    $this->actingAs($this->admin)->post("/admin/academic/years/{$active->id}/activate");
    $this->delete("/admin/academic/years/{$active->id}")->assertSessionHasErrors('record');

    $other = makeYear('2026/2027', '2026-08-01', '2027-07-31');
    Semester::create(['academic_year_id' => $other->id, 'name' => 'Ganjil', 'start_date' => '2026-08-01', 'end_date' => '2027-01-31']);
    $this->delete("/admin/academic/years/{$other->id}")->assertSessionHasErrors('record');

    $free = makeYear('2027/2028', '2027-08-01', '2028-07-31');
    $this->delete("/admin/academic/years/{$free->id}")->assertRedirect();
    expect(AcademicYear::withTrashed()->find($free->id)->trashed())->toBeTrue();
});
