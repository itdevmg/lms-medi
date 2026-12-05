<?php

declare(strict_types=1);

use App\Modules\Attempt\Models\QuizAttempt;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();
    $this->student = enrStudent();
    enrollIn($this->class, $this->student);
});

// --- Menu diringkas ---

it('keeps the sidebar short: participants and teachers reach the rest from the home and the class workspace', function (): void {
    $keys = fn ($page) => collect($page->toArray()['props']['navigation'])->pluck('key')->all();

    $this->actingAs($this->student)->get('/dashboard')->assertInertia(fn ($page) => expect($keys($page))->toBe(['dashboard', 'learner', 'mygrade']));
    $this->actingAs($this->teacher)->get('/dashboard')->assertInertia(fn ($page) => expect($keys($page))->toContain('dashboard', 'teaching', 'question')
        ->not->toContain('enrollment')->not->toContain('assignment')->not->toContain('quiz')->not->toContain('grading')->not->toContain('progress'));
});

// --- Ruang kerja class ---

it('gives a class manager one workspace with the pending work counted', function (): void {
    $assignment = makeAssignment();
    $this->actingAs($this->student)->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'x']);
    $essay = makeQuestion($this->course, 'essay', 'E');
    takeQuiz(makeQuiz($this->class, [$essay]), [$essay->id => 'jawaban']);

    foreach ([$this->teacher, $this->adminDps] as $manager) {
        $this->actingAs($manager)->get("/admin/classes/{$this->class->id}/workspace")->assertOk()->assertInertia(fn ($page) => $page->component('ClassRoom/Workspace')
            ->where('counts.participants', 1)->where('counts.to_grade', 1)->where('counts.essays', 1)->where('counts.assignments', 1));
    }
});

it('keeps the workspace away from students, other instructors and other branches', function (): void {
    $url = "/admin/classes/{$this->class->id}/workspace";

    $this->actingAs($this->student)->get($url)->assertForbidden();
    $this->actingAs(scopeTo(userAs('instructor'), $this->org, $this->dps))->get($url)->assertForbidden();
    $this->actingAs(scopeTo(userAs('admin_branch'), $this->org, $this->ubd))->get($url)->assertNotFound();
});

// --- Beranda ---

it('shows a participant what to continue and the nearest deadlines, hiding finished items', function (): void {
    $open = makeAssignment(['title' => 'Tugas terbuka', 'due_at' => now()->addDays(2)]);
    $done = makeAssignment(['title' => 'Tugas selesai', 'due_at' => now()->addDay()]);
    $this->actingAs($this->student)->post("/my/assignments/{$done->id}/submissions", ['body' => 'x']);
    $question = makeQuestion($this->course);
    $quiz = makeQuiz($this->class, [$question], ['title' => 'Kuis tutup besok', 'available_until' => now()->addDay()]);

    $this->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page->component('Dashboard/Index')
        ->has('learner.continue', 1)->where('learner.continue.0.class_id', $this->class->id)
        ->where('learner.deadlines', fn ($d) => collect($d)->pluck('title')->all() === ['Kuis tutup besok', 'Tugas terbuka'])
        ->where('inbox', null)->where('system', null));

    takeQuiz($quiz, [$question->id => optionId($question, true)]); // lulus → hilang dari tenggat
    $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('learner.deadlines', fn ($d) => collect($d)->pluck('title')->all() === ['Tugas terbuka']));
    expect($open->exists)->toBeTrue();
});

it('shows a teacher the action inbox, only for their own classes', function (): void {
    $other = enrStudent();
    enrollIn($this->class, $other);
    $assignment = makeAssignment();
    $this->actingAs($other)->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'x']);
    $otherTeacher = scopeTo(userAs('instructor'), $this->org, $this->dps);
    $this->actingAs($this->teacher)->get('/dashboard')->assertInertia(fn ($page) => $page->where('inbox.totals.to_grade', 1)->has('inbox.classes', 1)->where('inbox.classes.0.class_id', $this->class->id)->where('learner', null));
    $this->actingAs($otherTeacher)->get('/dashboard')->assertInertia(fn ($page) => $page->where('inbox.totals.to_grade', 0)->has('inbox.classes', 0));
});

it('shows system totals to the super admin only', function (): void {
    $this->actingAs($this->admin)->get('/dashboard')->assertInertia(fn ($page) => $page->where('system.classes', 1)->has('system.users'));
    $this->actingAs($this->teacher)->get('/dashboard')->assertInertia(fn ($page) => $page->where('system', null));
});

// --- Alat operasional ujian ---

it('lets a teacher extend a running attempt, and refuses closed ones and outsiders', function (): void {
    $question = makeQuestion($this->course);
    $quiz = makeQuiz($this->class, [$question], ['time_limit_min' => 10]);
    $this->actingAs($this->student)->post("/my/quizzes/{$quiz->id}/start");
    $attempt = QuizAttempt::firstOrFail();
    $deadline = $attempt->deadline_at;

    $this->actingAs(scopeTo(userAs('instructor'), $this->org, $this->dps))->put("/admin/attempts/{$attempt->id}/extend", ['minutes' => 10])->assertForbidden();
    $this->actingAs($this->student)->put("/admin/attempts/{$attempt->id}/extend", ['minutes' => 10])->assertForbidden();
    $this->actingAs($this->teacher)->put("/admin/attempts/{$attempt->id}/extend", ['minutes' => 0])->assertSessionHasErrors('minutes');
    $this->put("/admin/attempts/{$attempt->id}/extend", ['minutes' => 10])->assertSessionHasNoErrors();

    expect((int) round($deadline->diffInMinutes($attempt->fresh()->deadline_at)))->toBe(10)
        ->and(DB::table('activity_logs')->where('description', 'attempt.time_extended')->count())->toBe(1);

    $this->actingAs($this->student)->post("/my/attempts/{$attempt->id}/submit");
    $this->actingAs($this->teacher)->put("/admin/attempts/{$attempt->id}/extend", ['minutes' => 10])->assertSessionHasErrors('minutes');
});

it('lets a teacher grant an extra attempt, which the student can then use', function (): void {
    $question = makeQuestion($this->course);
    $quiz = makeQuiz($this->class, [$question], ['max_attempts' => 1]);
    takeQuiz($quiz, [$question->id => optionId($question, false)]);
    $this->post("/my/quizzes/{$quiz->id}/start")->assertSessionHasErrors('quiz');

    $this->actingAs($this->teacher)->post("/admin/quizzes/{$quiz->id}/extra-attempts", ['user_id' => $this->student->id])->assertSessionHasNoErrors();
    $this->actingAs($this->student)->post("/my/quizzes/{$quiz->id}/start")->assertSessionHasNoErrors();

    expect(QuizAttempt::count())->toBe(2)->and(DB::table('activity_logs')->where('description', 'attempt.extra_granted')->count())->toBe(1);

    $this->actingAs(scopeTo(userAs('instructor'), $this->org, $this->dps))->post("/admin/quizzes/{$quiz->id}/extra-attempts", ['user_id' => $this->student->id])->assertForbidden();
    $this->actingAs($this->student)->post("/admin/quizzes/{$quiz->id}/extra-attempts", ['user_id' => $this->student->id])->assertForbidden();
});
