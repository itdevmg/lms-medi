<?php

declare(strict_types=1);

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Progress\Events\CourseCompleted;
use App\Modules\Progress\Models\LearningHistory;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();
    $this->content = enrContent($this->course);        // 1 materi inti (lokal tidak ada)
    $this->student = enrStudent();
    enrollIn($this->class, $this->student);
    $this->question = makeQuestion($this->course);
    $this->quiz = makeQuiz($this->class, [$this->question], ['course_module_id' => $this->content['module']->id, 'passing_score' => 70]);
});

function completeMaterial($student, int $materialId): void
{
    test()->actingAs($student)->post('/my/classes/'.test()->class->id."/materials/{$materialId}/complete")->assertRedirect();
}

it('records learning history once per completion and per activity', function (): void {
    completeMaterial($this->student, $this->content['core']->id);
    completeMaterial($this->student, $this->content['core']->id); // klik ganda
    $assignment = makeAssignment();
    $this->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'x']);
    takeQuiz($this->quiz, [$this->question->id => optionId($this->question, true)]);

    expect(LearningHistory::orderBy('id')->pluck('event')->all())->toBe(['material_completed', 'assignment_submitted', 'quiz_submitted', 'course_completed'])
        ->and(LearningHistory::first()->branch_id)->toBe($this->dps->id);
});

it('fires CourseCompleted exactly once when every item is done', function (): void {
    Event::fake([CourseCompleted::class]);
    completeMaterial($this->student, $this->content['core']->id);
    Event::assertNotDispatched(CourseCompleted::class);

    $attempt = takeQuiz($this->quiz, [$this->question->id => optionId($this->question, true)]);
    $this->post("/my/attempts/{$attempt->id}/submit");

    Event::assertDispatchedTimes(CourseCompleted::class, 1);
    expect(LearningHistory::where('event', 'course_completed')->count())->toBe(1);
});

it('shows a class manager the progress of their participants only', function (): void {
    $other = enrStudent();
    enrollIn($this->class, $other);
    completeMaterial($this->student, $this->content['core']->id);

    $this->actingAs($this->teacher)->get("/admin/progress/{$this->class->id}")->assertOk()->assertInertia(fn ($page) => $page->component('Progress/Show')
        ->where('summary.participants', 2)->where('summary.total_items', 2)->where('summary.completed', 0)->where('summary.average', 25)
        ->where('rows', fn ($rows) => collect($rows)->firstWhere('user_id', $this->student->id)['percent'] === 50 && collect($rows)->firstWhere('user_id', $other->id)['status'] === 'not_started'));
    $this->actingAs($this->adminDps)->get("/admin/progress/{$this->class->id}")->assertOk();
    $this->get('/admin/progress')->assertOk()->assertInertia(fn ($page) => $page->component('Progress/Index'));
});

it('keeps progress away from students, other instructors and other branches', function (): void {
    $stranger = scopeTo(userAs('instructor'), $this->org, $this->dps);
    $adminUbd = scopeTo(userAs('admin_branch'), $this->org, $this->ubd);

    $this->actingAs($this->student)->get('/admin/progress')->assertForbidden();
    $this->get("/admin/progress/{$this->class->id}")->assertForbidden();
    $this->actingAs($stranger)->get("/admin/progress/{$this->class->id}")->assertForbidden();
    $this->actingAs($adminUbd)->get("/admin/progress/{$this->class->id}")->assertNotFound();
});

it('shows a participant only their own progress and history, and keeps it after the class completes', function (): void {
    $other = enrStudent();
    $otherEnrollment = enrollIn($this->class, $other);
    completeMaterial($this->student, $this->content['core']->id);
    completeMaterial($other, $this->content['core']->id);

    $this->actingAs($this->student)->get('/my/progress')->assertOk()->assertInertia(fn ($page) => $page->component('MyProgress/Index')
        ->has('courses', 1)->where('courses.0.progress.percent', 50)->where('courses.0.status_label', 'Sedang belajar')
        ->has('history', 1)->where('history.0.event', 'material_completed')->where('history.0.subject', 'Inti'));

    // kelas selesai: riwayat dan progress tetap terlihat
    Enrollment::where('user_id', $this->student->id)->update(['status' => 'completed']);
    $this->get('/my/progress')->assertInertia(fn ($page) => $page->has('courses', 1)->has('history', 1));
    $this->actingAs($this->teacher)->get('/my/progress')->assertForbidden();
    expect($otherEnrollment->exists)->toBeTrue();
});
