<?php

declare(strict_types=1);

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentStatusHistory;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Models\LearningMaterial;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();
});

// --- Mendaftarkan peserta ---

it('enrolls eligible students as active, with history and audit', function (): void {
    $a = enrStudent();
    $b = enrStudent();

    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$a->id, $b->id]])
        ->assertRedirect('/admin/enrollments?class_id='.$this->class->id);

    $enrollment = Enrollment::where('user_id', $a->id)->firstOrFail();
    expect(Enrollment::count())->toBe(2)
        ->and($enrollment->status)->toBe(EnrollmentStatus::Active)
        ->and($enrollment->enrolled_by)->toBe($this->adminDps->id)
        ->and($enrollment->branch_id)->toBe($this->dps->id)
        ->and(EnrollmentStatusHistory::where('enrollment_id', $enrollment->id)->count())->toBe(1)
        ->and(DB::table('activity_logs')->where('description', 'enrollment.created')->count())->toBe(2);
});

it('cannot enroll the same person twice, and skips an existing participant', function (): void {
    $a = enrStudent();
    $payload = ['class_id' => $this->class->id, 'user_ids' => [$a->id]];

    $this->actingAs($this->adminDps)->post('/admin/enrollments', $payload)->assertSessionHasNoErrors();
    $this->post('/admin/enrollments', $payload)->assertSessionHasNoErrors();

    expect(Enrollment::count())->toBe(1);
});

it('re-activates a participant who dropped earlier, keeping history', function (): void {
    $a = enrStudent();
    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$a->id]]);
    $enrollment = Enrollment::firstOrFail();
    $this->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'dropped'])->assertSessionHasNoErrors();
    $this->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$a->id]]);

    expect(Enrollment::count())->toBe(1)
        ->and($enrollment->fresh()->status)->toBe(EnrollmentStatus::Active)
        ->and($enrollment->histories()->count())->toBe(3);
});

it('rejects people who do not fit the class: not a student, other branch', function (): void {
    $notStudent = userAs('instructor');
    $otherBranch = enrStudent($this->ubd);

    foreach ([$notStudent, $otherBranch] as $person) {
        $this->actingAs($this->admin)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$person->id]])
            ->assertSessionHasErrors('user_ids');
    }

    expect(Enrollment::count())->toBe(0);
});

it('honours capacity and refuses closed classes', function (): void {
    $small = enrClass($this->course, 'Kecil', $this->dps, [$this->teacher], capacity: 1);
    [$a, $b] = [enrStudent(), enrStudent()];

    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $small->id, 'user_ids' => [$a->id, $b->id]])->assertSessionHasErrors('user_ids');
    expect(Enrollment::count())->toBe(0);

    $this->post('/admin/enrollments', ['class_id' => $small->id, 'user_ids' => [$a->id]])->assertSessionHasNoErrors();
    expect(Enrollment::count())->toBe(1);

    $this->class->forceFill(['status' => 'closed'])->save();
    $this->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$b->id]])->assertSessionHasErrors('class_id');
});

// --- Status ---

it('follows the allowed status transitions and keeps the record', function (): void {
    $a = enrStudent();
    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$a->id]]);
    $enrollment = Enrollment::firstOrFail();

    $this->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'pending'])->assertSessionHasErrors('status');
    $this->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'suspended', 'reason' => 'Cuti'])->assertSessionHasNoErrors();
    $this->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'active'])->assertSessionHasNoErrors();
    $this->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'completed'])->assertSessionHasNoErrors();
    $this->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'active'])->assertSessionHasErrors('status');

    $fresh = $enrollment->fresh();
    expect($fresh->status)->toBe(EnrollmentStatus::Completed)->and($fresh->completed_at)->not->toBeNull()
        ->and($fresh->histories()->count())->toBe(4)
        ->and($fresh->histories()->where('reason', 'Cuti')->exists())->toBeTrue();
});

// --- Gerbang akses materi ---

it('gates learning content on an ACTIVE enrollment only', function (): void {
    $content = enrContent($this->course);
    $student = enrStudent();
    $urls = ["/learning/courses/{$this->course->id}", "/learning/lessons/{$content['lesson']->id}", "/learning/materials/{$content['core']->id}"];

    foreach ($urls as $url) {
        $this->actingAs($student)->get($url)->assertForbidden();
    }

    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]]);
    $enrollment = Enrollment::firstOrFail();
    foreach ($urls as $url) {
        $this->actingAs($student)->get($url)->assertOk();
    }

    foreach (['suspended', 'dropped'] as $status) {
        $this->actingAs($this->adminDps)->put("/admin/enrollments/{$enrollment->id}/status", ['status' => $status]);
        $this->actingAs($student)->get($urls[0])->assertForbidden();
        $this->actingAs($this->adminDps)->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'active']);
    }
});

it('shows a participant only the local material of the class they are active in', function (): void {
    $other = enrClass($this->course, 'Kelas B', $this->dps, [$this->teacher]);
    $mine = enrContent($this->course, $this->class);
    $theirs = new LearningMaterial(['type' => MaterialType::RichText, 'title' => 'Lokal B', 'body' => '<p>b</p>']);
    $theirs->forceFill(['lesson_id' => $mine['lesson']->id, 'position' => 3, 'is_published' => true, 'class_id' => $other->id])->save();

    $student = enrStudent();
    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]]);

    $this->actingAs($student)->get("/learning/materials/{$mine['local']->id}")->assertOk();
    $this->get("/learning/materials/{$theirs->id}")->assertNotFound();
    $this->get("/learning/materials/{$mine['core']->id}")->assertOk();
});

it('does not let a participant manage content', function (): void {
    $content = enrContent($this->course);
    $student = enrStudent();
    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]]);

    $this->actingAs($student)->get("/learning/courses/{$this->course->id}/modules/create")->assertForbidden();
    $this->put("/learning/materials/{$content['core']->id}", ['title' => 'X'])->assertForbidden();
});

// --- Otorisasi & isolasi ---

it('keeps participant management away from students and unrelated roles', function (): void {
    $student = enrStudent();
    $enrollment = (function () use ($student) {
        $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]]);

        return Enrollment::firstOrFail();
    })();

    $this->actingAs($student)->get('/admin/enrollments')->assertForbidden();
    $this->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]])->assertForbidden();
    $this->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'dropped'])->assertForbidden();
    $this->actingAs(userAs('instructor'))->get('/admin/enrollments')->assertOk(); // instruktur boleh melihat, tetapi hanya class yang diampu
    $this->actingAs($this->teacher)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]])->assertForbidden();
});

it('limits an instructor to the classes they teach', function (): void {
    $student = enrStudent();
    $stranger = scopeTo(userAs('instructor'), $this->org, $this->dps);
    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]]);
    $enrollment = Enrollment::firstOrFail();

    $this->actingAs($stranger)->get('/admin/enrollments')->assertOk()->assertInertia(fn ($page) => $page->where('items.total', 0));
    $this->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'dropped'])->assertForbidden();
    $this->actingAs($this->teacher)->get('/admin/enrollments')->assertInertia(fn ($page) => $page->where('items.total', 1));
});

it('hides other branches: an admin of another branch gets 404 and sees nothing', function (): void {
    $student = enrStudent();
    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]]);
    $enrollment = Enrollment::firstOrFail();
    $adminUbd = scopeTo(userAs('admin_branch'), $this->org, $this->ubd);

    $this->actingAs($adminUbd)->get('/admin/enrollments')->assertInertia(fn ($page) => $page->where('items.total', 0));
    $this->get("/admin/enrollments?class_id={$this->class->id}")->assertInertia(fn ($page) => $page->where('items.total', 0));
    $this->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]])->assertNotFound();
    $this->put("/admin/enrollments/{$enrollment->id}/status", ['status' => 'dropped'])->assertNotFound();
    $this->get("/admin/enrollments/participant-options?class_id={$this->class->id}")->assertNotFound();
});

it('lists eligible participants for a class, within the caller scope', function (): void {
    $fit = enrStudent();
    enrStudent($this->ubd);
    userAs('instructor');

    $this->actingAs($this->adminDps)->getJson("/admin/enrollments/participant-options?class_id={$this->class->id}")
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.value', (string) $fit->id);
});

// --- My Courses ---

it('shows a student their own courses only, with access only when active', function (): void {
    [$mine, $other] = [enrStudent(), enrStudent()];
    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$mine->id, $other->id]]);
    Enrollment::where('user_id', $other->id)->firstOrFail()->forceFill(['status' => 'dropped'])->save();

    $this->actingAs($mine)->get('/my/courses')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Learner/Index')->has('courses', 1)->where('courses.0.can_open', true)->where('courses.0.course_title', 'Course HSK101'));
    $this->actingAs($other)->get('/my/courses')->assertInertia(fn ($page) => $page->has('courses', 1)->where('courses.0.can_open', false));
    $this->actingAs($this->teacher)->get('/my/courses')->assertForbidden();
});
