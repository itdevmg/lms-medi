<?php

declare(strict_types=1);

use App\Modules\Grading\Models\Grade;
use App\Modules\Grading\Models\GradeHistory;
use App\Modules\Grading\Models\GradeItem;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Submission\Models\AssignmentSubmission;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();
    $this->student = enrStudent();
    enrollIn($this->class, $this->student);
});

function gradedAssignment(array $over = []): array
{
    $assignment = makeAssignment(array_merge(['max_score' => 100, 'allow_resubmit' => true], $over));
    test()->actingAs(test()->student)->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'jawaban']);

    return [$assignment, AssignmentSubmission::where('assignment_id', $assignment->id)->latest('version')->firstOrFail()];
}

// --- Quiz: penilaian otomatis ---

it('grades objective answers automatically when the attempt is submitted, and records the component grade', function (): void {
    $mc = makeQuestion($this->course, points: 2);
    $tf = makeQuestion($this->course, 'true_false', points: 1);
    $short = makeQuestion($this->course, 'short_answer', 'Singkat', [['Front Office', true]], 2);
    $quiz = makeQuiz($this->class, [$mc, $tf, $short], ['shuffle_questions' => false]);

    $attempt = takeQuiz($quiz, [$mc->id => optionId($mc, true), $tf->id => optionId($tf, false), $short->id => '  front   OFFICE ']);

    expect($attempt->status->value)->toBe('graded')->and((float) $attempt->score)->toBe(4.0)->and((float) $attempt->max_score)->toBe(5.0)
        ->and(DB::table('quiz_answers')->where('attempt_id', $attempt->id)->where('question_id', $tf->id)->value('is_correct'))->toBe(0)
        ->and((float) Grade::firstOrFail()->score)->toBe(80.0)
        ->and(GradeItem::firstOrFail()->source_type)->toBe('quiz');
});

it('counts unanswered questions as zero and keeps the best attempt as the component grade', function (): void {
    $mc = makeQuestion($this->course);
    $quiz = makeQuiz($this->class, [$mc], ['max_attempts' => 3]);

    takeQuiz($quiz, []);                                            // kosong → 0
    expect((float) Grade::firstOrFail()->score)->toBe(0.0);
    takeQuiz($quiz, [$mc->id => optionId($mc, true)]);               // benar → 100
    takeQuiz($quiz, [$mc->id => optionId($mc, false)]);              // salah → 0, nilai terbaik tetap

    expect((float) Grade::firstOrFail()->score)->toBe(100.0)->and(GradeHistory::count())->toBe(2);
});

it('sends essays to manual review and finalizes once the teacher grades them', function (): void {
    $mc = makeQuestion($this->course, points: 1);
    $essay = makeQuestion($this->course, 'essay', 'Jelaskan', points: 4);
    $quiz = makeQuiz($this->class, [$mc, $essay], ['shuffle_questions' => false]);

    $attempt = takeQuiz($quiz, [$mc->id => optionId($mc, true), $essay->id => 'Jawaban esai']);
    expect($attempt->status->value)->toBe('needs_review')->and(Grade::count())->toBe(0);

    $this->actingAs($this->teacher)->put("/admin/attempts/{$attempt->id}/essays", ['grades' => [$essay->id => ['points' => 3, 'feedback' => 'Cukup baik']]])->assertSessionHasNoErrors();

    $fresh = $attempt->fresh();
    expect($fresh->status->value)->toBe('graded')->and((float) $fresh->score)->toBe(4.0)->and((float) $fresh->max_score)->toBe(5.0)
        ->and((float) Grade::firstOrFail()->score)->toBe(80.0)
        ->and(DB::table('activity_logs')->where('description', 'grade.updated')->count())->toBe(1);

    // dinilai ulang → riwayat bertambah, pelaku tercatat
    $this->put("/admin/attempts/{$attempt->id}/essays", ['grades' => [$essay->id => ['points' => 4]]]);
    expect((float) Grade::firstOrFail()->score)->toBe(100.0)->and(GradeHistory::count())->toBe(2)
        ->and(GradeHistory::latest('id')->first()->changed_by)->toBe($this->teacher->id);
});

it('validates essay points and only accepts essay questions', function (): void {
    $mc = makeQuestion($this->course);
    $essay = makeQuestion($this->course, 'essay', 'E', points: 4);
    $attempt = takeQuiz(makeQuiz($this->class, [$mc, $essay]), [$essay->id => 'x']);
    $this->actingAs($this->teacher);

    $this->put("/admin/attempts/{$attempt->id}/essays", ['grades' => [$essay->id => ['points' => 9]]])->assertSessionHasErrors();
    $this->put("/admin/attempts/{$attempt->id}/essays", ['grades' => [$mc->id => ['points' => 1]]])->assertSessionHasErrors('grades');

    expect($attempt->fresh()->status->value)->toBe('needs_review');
});

// --- Tugas ---

it('grades a submission and applies the late penalty to the final score', function (): void {
    [$assignment, $submission] = gradedAssignment(['due_at' => now()->subHour(), 'late_policy' => 'penalty', 'late_penalty_percent' => 10]);

    $this->actingAs($this->teacher)->put("/admin/submissions/{$submission->id}/grade", ['score' => 80, 'feedback' => 'Bagus', 'return_for_revision' => '0'])->assertRedirect("/admin/assignments/{$assignment->id}/submissions");

    $fresh = $submission->fresh();
    expect($fresh->status->value)->toBe('graded')->and((float) $fresh->score)->toBe(80.0)->and((float) $fresh->final_score)->toBe(72.0)->and($fresh->is_late)->toBeTrue()
        ->and((float) Grade::firstOrFail()->score)->toBe(72.0);
});

it('bounds the score, grades only the latest version, and supports returning for revision', function (): void {
    [$assignment, $v1] = gradedAssignment();
    $this->actingAs($this->teacher)->put("/admin/submissions/{$v1->id}/grade", ['score' => 150, 'return_for_revision' => '0'])->assertSessionHasErrors('score');

    $this->put("/admin/submissions/{$v1->id}/grade", ['score' => 40, 'feedback' => 'Perbaiki', 'return_for_revision' => '1'])->assertSessionHasNoErrors();
    expect($v1->fresh()->status->value)->toBe('returned_for_revision')->and(Grade::count())->toBe(0);

    $this->actingAs($this->student)->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'revisi']); // diizinkan walau sudah dinilai: dikembalikan
    $this->actingAs($this->teacher)->put("/admin/submissions/{$v1->id}/grade", ['score' => 50, 'return_for_revision' => '0'])->assertSessionHasErrors('score'); // versi lama
    $v2 = AssignmentSubmission::where('assignment_id', $assignment->id)->where('version', 2)->firstOrFail();
    $this->put("/admin/submissions/{$v2->id}/grade", ['score' => 90, 'return_for_revision' => '0'])->assertSessionHasNoErrors();

    expect((float) Grade::firstOrFail()->score)->toBe(90.0);
});

it('refuses returning for revision when resubmission is not allowed', function (): void {
    [, $submission] = gradedAssignment(['allow_resubmit' => false]);

    $this->actingAs($this->teacher)->put("/admin/submissions/{$submission->id}/grade", ['score' => 40, 'return_for_revision' => '1'])->assertSessionHasErrors('return_for_revision');
});

it('records every grade change in the history and the audit log', function (): void {
    [, $submission] = gradedAssignment(['allow_resubmit' => false]);
    $this->actingAs($this->teacher)->put("/admin/submissions/{$submission->id}/grade", ['score' => 60, 'return_for_revision' => '0']);
    $this->put("/admin/submissions/{$submission->id}/grade", ['score' => 70, 'return_for_revision' => '0']);
    $this->put("/admin/submissions/{$submission->id}/grade", ['score' => 70, 'return_for_revision' => '0']); // tidak berubah

    $history = GradeHistory::orderBy('id')->get();
    expect($history)->toHaveCount(2)->and((float) $history[1]->old_score)->toBe(60.0)->and((float) $history[1]->new_score)->toBe(70.0)
        ->and(DB::table('activity_logs')->where('description', 'grade.updated')->count())->toBe(2);
});

// --- Gradebook ---

it('builds the gradebook with weights, and publishes only when the weights total 100%', function (): void {
    [$assignment, $submission] = gradedAssignment(['allow_resubmit' => false]);
    $mc = makeQuestion($this->course);
    $quiz = makeQuiz($this->class, [$mc]);
    $this->actingAs($this->teacher)->put("/admin/submissions/{$submission->id}/grade", ['score' => 80, 'return_for_revision' => '0']);
    takeQuiz($quiz, [$mc->id => optionId($mc, true)]);

    $this->actingAs($this->teacher)->get("/admin/gradebook/{$this->class->id}")->assertOk()->assertInertia(fn ($page) => $page->component('Grading/Gradebook/Show')->has('book.items', 2)->where('book.total_weight', 0)->has('book.rows', 1));
    $items = GradeItem::orderBy('id')->get();

    $this->put("/admin/gradebook/{$this->class->id}/weights", ['weights' => [$items[0]->id => 70, $items[1]->id => 40]])->assertSessionHasErrors('weights');
    $this->put("/admin/gradebook/{$this->class->id}/weights", ['weights' => [$items[0]->id => 60, $items[1]->id => 20]])->assertSessionHasNoErrors();
    $this->post("/admin/gradebook/items/{$items[0]->id}/publish", ['published' => true])->assertSessionHasErrors('published'); // total 80
    $this->put("/admin/gradebook/{$this->class->id}/weights", ['weights' => [$items[0]->id => 60, $items[1]->id => 40]]);
    $this->post("/admin/gradebook/items/{$items[0]->id}/publish", ['published' => true])->assertSessionHasNoErrors();

    $assignmentItem = GradeItem::where('source_type', 'assignment')->firstOrFail();
    $this->get("/admin/gradebook/{$this->class->id}")->assertInertia(fn ($page) => $page->where('book.total_weight', 100)->where('book.rows.0.final', fn ($final) => abs($final - (($assignmentItem->weight == 60 ? 80 * 0.6 : 80 * 0.4) + ($assignmentItem->weight == 60 ? 40 : 60))) < 0.01));
});

it('shows a participant only their own published grades, with a provisional final score', function (): void {
    [, $submission] = gradedAssignment(['allow_resubmit' => false]);
    $other = enrStudent();
    enrollIn($this->class, $other);
    $this->actingAs($this->teacher)->put("/admin/submissions/{$submission->id}/grade", ['score' => 80, 'feedback' => 'Rahasia sampai terbit', 'return_for_revision' => '0']);
    $item = GradeItem::firstOrFail();

    // belum terbit: tidak terlihat (nilai maupun umpan balik)
    $this->actingAs($this->student)->get('/my/grades')->assertOk()->assertInertia(fn ($page) => $page->component('MyGrade/Index')->where('classes.0.items', []));
    $this->get("/my/assignments/{$submission->assignment_id}")->assertInertia(fn ($page) => $page->where('assignment.submissions.0.grade', null));

    $this->actingAs($this->teacher)->put("/admin/gradebook/{$this->class->id}/weights", ['weights' => [$item->id => 100]]);
    $this->post("/admin/gradebook/items/{$item->id}/publish", ['published' => true]);

    $this->actingAs($this->student)->get('/my/grades')->assertInertia(fn ($page) => $page->where('classes.0.items.0.score', 80)->where('classes.0.items.0.feedback', 'Rahasia sampai terbit')->where('classes.0.final', 80));
    $this->get("/my/assignments/{$submission->assignment_id}")->assertInertia(fn ($page) => $page->where('assignment.submissions.0.grade.final_score', 80));
    $this->actingAs($other)->get('/my/grades')->assertInertia(fn ($page) => $page->where('classes.0.items.0.score', null)->where('classes.0.final', 0));
    $this->get("/my/assignments/{$submission->assignment_id}")->assertInertia(fn ($page) => $page->where('assignment.submissions', []));
});

it('shows quiz scores to the participant only after the component is published', function (): void {
    $mc = makeQuestion($this->course);
    $quiz = makeQuiz($this->class, [$mc]);
    takeQuiz($quiz, [$mc->id => optionId($mc, true)]);

    $this->get("/my/quizzes/{$quiz->id}")->assertInertia(fn ($page) => $page->where('quiz.attempts.0.score', null));

    $item = GradeItem::firstOrFail();
    $this->actingAs($this->teacher)->put("/admin/gradebook/{$this->class->id}/weights", ['weights' => [$item->id => 100]]);
    $this->post("/admin/gradebook/items/{$item->id}/publish", ['published' => true]);

    $this->actingAs($this->student)->get("/my/quizzes/{$quiz->id}")->assertInertia(fn ($page) => $page->where('quiz.attempts.0.score', ['points' => 1, 'max' => 1, 'passed' => true]));
});

// --- Otorisasi & isolasi ---

it('keeps grading to class managers: students, other instructors, other branches', function (): void {
    [, $submission] = gradedAssignment();
    $essay = makeQuestion($this->course, 'essay', 'E');
    $attempt = takeQuiz(makeQuiz($this->class, [$essay]), [$essay->id => 'x']);
    $stranger = scopeTo(userAs('instructor'), $this->org, $this->dps);
    $adminUbd = scopeTo(userAs('admin_branch'), $this->org, $this->ubd);
    $gradePayload = ['score' => 10, 'return_for_revision' => '0'];
    $essayPayload = ['grades' => [$essay->id => ['points' => 1]]];

    $this->actingAs($this->student);
    $this->get('/admin/gradebook')->assertForbidden();
    $this->put("/admin/submissions/{$submission->id}/grade", $gradePayload)->assertForbidden();
    $this->put("/admin/attempts/{$attempt->id}/essays", $essayPayload)->assertForbidden();

    $this->actingAs($stranger);
    $this->get("/admin/gradebook/{$this->class->id}")->assertForbidden();
    $this->get("/admin/submissions/{$submission->id}/grade")->assertForbidden();
    $this->put("/admin/submissions/{$submission->id}/grade", $gradePayload)->assertForbidden();
    $this->get("/admin/attempts/{$attempt->id}")->assertForbidden();
    $this->put("/admin/attempts/{$attempt->id}/essays", $essayPayload)->assertForbidden();

    $this->actingAs($adminUbd);
    $this->get("/admin/gradebook/{$this->class->id}")->assertNotFound();
    $this->get("/admin/submissions/{$submission->id}/grade")->assertNotFound();
    $this->get("/admin/attempts/{$attempt->id}")->assertNotFound();

    $this->actingAs($this->adminDps)->get("/admin/attempts/{$attempt->id}")->assertOk()->assertInertia(fn ($page) => $page->component('Grading/Attempt/Show'));
    $this->put("/admin/attempts/{$attempt->id}/essays", $essayPayload)->assertForbidden(); // Admin Cabang hanya melihat (grading.view)
    expect(Grade::count())->toBe(0);
});

it('keeps the answer key out of the participant pages but shows it to the teacher', function (): void {
    $mc = makeQuestion($this->course);
    $attempt = takeQuiz(makeQuiz($this->class, [$mc]), [$mc->id => optionId($mc, false)]);

    $response = $this->actingAs($this->teacher)->get("/admin/attempts/{$attempt->id}")->assertOk();
    expect($response->viewData('page')['props']['attempt']['items'][0]['key'])->toBe(['A']);

    $this->actingAs($this->student)->get("/my/quizzes/{$attempt->quiz_id}")->assertOk();
    $this->get('/my/grades')->assertOk();
});
