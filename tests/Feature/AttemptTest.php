<?php

declare(strict_types=1);

use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Quiz\Models\Quiz;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();
    $this->mc1 = makeQuestion($this->course, body: 'MC1');
    $this->tf = makeQuestion($this->course, 'true_false', 'TF1');
    $this->short = makeQuestion($this->course, 'short_answer', 'Singkat?', [['fo', true]]);
    $this->essay = makeQuestion($this->course, 'essay', 'Jelaskan');
    $this->quiz = makeQuiz($this->class, [$this->mc1, $this->tf, $this->short, $this->essay], ['time_limit_min' => 10, 'max_attempts' => 2]);
    $this->student = enrStudent();
    enrollIn($this->class, $this->student);
});

function startAttempt(?Quiz $quiz = null, $user = null): QuizAttempt
{
    test()->actingAs($user ?? test()->student)->post('/my/quizzes/'.($quiz ?? test()->quiz)->id.'/start')->assertRedirect();

    return QuizAttempt::query()->latest('id')->firstOrFail();
}

function answerUrl(QuizAttempt $attempt): string
{
    return "/my/attempts/{$attempt->id}/answers";
}

it('starts an attempt with server-side times and a stored layout', function (): void {
    $attempt = startAttempt();

    expect($attempt->attempt_no)->toBe(1)->and($attempt->status->value)->toBe('in_progress')
        ->and($attempt->started_at->diffInMinutes($attempt->deadline_at))->toEqualWithDelta(10, 0.1)
        ->and($attempt->layout['questions'])->toHaveCount(4)
        ->and($attempt->layout['options'])->toHaveCount(2) // hanya pilihan ganda & benar/salah
        ->and($attempt->branch_id)->toBe($this->dps->id)
        ->and(DB::table('activity_logs')->where('description', 'attempt.started')->count())->toBe(1);
});

it('resumes the running attempt on a double start instead of creating another', function (): void {
    $first = startAttempt();
    $second = startAttempt();

    expect($second->id)->toBe($first->id)->and(QuizAttempt::count())->toBe(1);
});

it('never sends the answer key to the participant while taking the quiz', function (): void {
    $attempt = startAttempt();

    $response = $this->get("/my/attempts/{$attempt->id}")->assertOk()->assertInertia(fn ($page) => $page->component('Attempt/Take')->has('attempt.questions', 4));
    $json = json_encode($response->viewData('page')['props']);

    expect($json)->not->toContain('is_correct')->and($json)->not->toContain('"fo"');
    foreach ($response->viewData('page')['props']['attempt']['questions'] as $question) {
        expect($question)->not->toHaveKey('correct');
        foreach ($question['options'] as $option) {
            expect(array_keys($option))->toBe(['id', 'body']);
        }
    }
});

it('draws a subset from the bank and shuffles options per attempt', function (): void {
    $sampled = makeQuiz($this->class, [$this->mc1, $this->tf, $this->short, $this->essay], ['title' => 'Sampel', 'questions_per_attempt' => 2, 'max_attempts' => 5]);
    $attempt = startAttempt($sampled);

    expect($attempt->layout['questions'])->toHaveCount(2)->and(array_unique($attempt->layout['questions']))->toHaveCount(2);
    $this->get("/my/attempts/{$attempt->id}")->assertInertia(fn ($page) => $page->has('attempt.questions', 2));
});

it('requires an active enrollment and a published quiz, and hides other branches', function (): void {
    $pending = enrStudent();
    enrollIn($this->class, $pending, 'pending');
    $outsider = enrStudent();
    $otherBranch = enrStudent($this->ubd);
    $draft = makeQuiz($this->class, [$this->mc1], ['title' => 'Draf', 'is_published' => false]);

    foreach ([[$pending, 403], [$outsider, 403], [$otherBranch, 404]] as [$person, $status]) {
        $this->actingAs($person)->get("/my/quizzes/{$this->quiz->id}")->assertStatus($status);
        $this->post("/my/quizzes/{$this->quiz->id}/start")->assertStatus($status);
    }
    $this->actingAs($this->student)->post("/my/quizzes/{$draft->id}/start")->assertForbidden();
    $this->actingAs($this->teacher)->get('/my/quizzes')->assertForbidden();

    expect(QuizAttempt::count())->toBe(0);
});

it('enforces the schedule and the attempt limit', function (): void {
    $future = makeQuiz($this->class, [$this->mc1], ['title' => 'Nanti', 'available_from' => now()->addDay()]);
    $past = makeQuiz($this->class, [$this->mc1], ['title' => 'Lalu', 'available_until' => now()->subMinute()]);
    $this->actingAs($this->student);

    $this->post("/my/quizzes/{$future->id}/start")->assertSessionHasErrors('quiz');
    $this->post("/my/quizzes/{$past->id}/start")->assertSessionHasErrors('quiz');

    $one = makeQuiz($this->class, [$this->mc1], ['title' => 'Sekali', 'max_attempts' => 1]);
    $attempt = startAttempt($one);
    $this->post("/my/attempts/{$attempt->id}/submit")->assertRedirect();
    $this->post("/my/quizzes/{$one->id}/start")->assertSessionHasErrors('quiz');

    expect(QuizAttempt::where('quiz_id', $one->id)->count())->toBe(1);
});

it('saves answers idempotently and keeps the latest one when requests arrive out of order', function (): void {
    $attempt = startAttempt();
    $options = $attempt->layout['options'][$this->mc1->id];

    $this->postJson(answerUrl($attempt), ['question_id' => $this->mc1->id, 'option_id' => $options[0], 'seq' => 1])->assertOk()->assertJsonPath('ok', true);
    $this->postJson(answerUrl($attempt), ['question_id' => $this->mc1->id, 'option_id' => $options[0], 'seq' => 1])->assertOk(); // kirim ganda
    $this->postJson(answerUrl($attempt), ['question_id' => $this->mc1->id, 'option_id' => $options[1], 'seq' => 5])->assertOk();
    $this->postJson(answerUrl($attempt), ['question_id' => $this->mc1->id, 'option_id' => $options[2], 'seq' => 3])->assertOk(); // datang terlambat

    $rows = DB::table('quiz_answers')->where('attempt_id', $attempt->id)->get();
    expect($rows)->toHaveCount(1)->and($rows[0]->option_id)->toBe($options[1])->and($rows[0]->seq)->toBe(5);

    $this->get("/my/attempts/{$attempt->id}")->assertInertia(fn ($page) => $page->where("attempt.answers.{$this->mc1->id}.option_id", $options[1])->where('attempt.last_seq', 5));
});

it('stores text answers and rejects invalid ones', function (): void {
    $attempt = startAttempt();

    $this->postJson(answerUrl($attempt), ['question_id' => $this->essay->id, 'text' => 'Jawaban esai saya', 'seq' => 1])->assertOk();
    $this->postJson(answerUrl($attempt), ['question_id' => $this->short->id, 'text' => 'FO', 'seq' => 1])->assertOk();
    $this->postJson(answerUrl($attempt), ['question_id' => $this->mc1->id, 'option_id' => 999999, 'seq' => 1])->assertStatus(422);
    $this->postJson(answerUrl($attempt), ['question_id' => makeQuestion($this->course)->id, 'option_id' => 1, 'seq' => 1])->assertStatus(422); // bukan soal attempt ini

    expect(DB::table('quiz_answers')->where('attempt_id', $attempt->id)->where('question_id', $this->essay->id)->value('text'))->toBe('Jawaban esai saya')
        ->and(DB::table('quiz_answers')->where('attempt_id', $attempt->id)->count())->toBe(2);
});

it('rejects answers after the server deadline and closes the attempt as timed out', function (): void {
    $attempt = startAttempt();
    $options = $attempt->layout['options'][$this->mc1->id];
    $this->postJson(answerUrl($attempt), ['question_id' => $this->mc1->id, 'option_id' => $options[0], 'seq' => 1])->assertOk();

    $this->travel(11)->minutes();

    $this->postJson(answerUrl($attempt), ['question_id' => $this->mc1->id, 'option_id' => $options[1], 'seq' => 2])->assertStatus(422)->assertJsonValidationErrors('attempt');
    $fresh = $attempt->fresh();
    expect($fresh->status->value)->toBe('graded')->and($fresh->timed_out)->toBeTrue()
        ->and(DB::table('quiz_answers')->where('attempt_id', $attempt->id)->value('option_id'))->toBe($options[0]); // jawaban sebelum batas tetap

    $this->get("/my/attempts/{$attempt->id}")->assertRedirect("/my/classes/{$this->class->id}?item=quiz%3A{$this->quiz->id}");
});

it('accepts answers within the network grace after the deadline', function (): void {
    $attempt = startAttempt();
    $this->travel(10)->minutes();
    $this->travel(3)->seconds();

    $this->postJson(answerUrl($attempt), ['question_id' => $this->essay->id, 'text' => 'tepat waktu', 'seq' => 1])->assertOk();
});

it('submits idempotently and refuses further answers', function (): void {
    $attempt = startAttempt();
    $this->post("/my/attempts/{$attempt->id}/submit")->assertRedirect("/my/classes/{$this->class->id}?item=quiz%3A{$this->quiz->id}");
    $submittedAt = $attempt->fresh()->submitted_at;

    $this->travel(1)->minutes();
    $this->post("/my/attempts/{$attempt->id}/submit")->assertRedirect();

    expect($attempt->fresh()->submitted_at->equalTo($submittedAt))->toBeTrue()->and($attempt->fresh()->timed_out)->toBeFalse()
        ->and(DB::table('activity_logs')->where('description', 'attempt.submitted')->count())->toBe(1);
    $this->postJson(answerUrl($attempt), ['question_id' => $this->essay->id, 'text' => 'x', 'seq' => 1])->assertStatus(422);
});

it('keeps attempts private to their owner', function (): void {
    $attempt = startAttempt();
    $classmate = enrStudent();
    enrollIn($this->class, $classmate);

    $this->actingAs($classmate)->get("/my/attempts/{$attempt->id}")->assertNotFound();
    $this->postJson(answerUrl($attempt), ['question_id' => $this->essay->id, 'text' => 'x', 'seq' => 1])->assertNotFound();
    $this->post("/my/attempts/{$attempt->id}/submit")->assertNotFound();
    $this->actingAs($this->teacher)->get("/my/attempts/{$attempt->id}")->assertForbidden();

    expect($attempt->fresh()->isInProgress())->toBeTrue();
});

it('lists a participant their quizzes and lets managers review the attempts', function (): void {
    startAttempt();
    makeQuiz($this->class, [$this->mc1], ['title' => 'Belum terbit', 'is_published' => false]);

    $this->get('/my/quizzes')->assertOk()->assertInertia(fn ($page) => $page->component('Attempt/Mine/Index')->has('quizzes', 1)->where('quizzes.0.attempts_used', 1)->where('quizzes.0.in_progress', true));

    $url = "/admin/quizzes/{$this->quiz->id}/attempts";
    $this->actingAs($this->teacher)->get($url)->assertOk()->assertInertia(fn ($page) => $page->component('Attempt/Review/Index')->where('items.total', 1)->where('items.data.0.total', 4));
    $this->actingAs($this->adminDps)->get($url)->assertOk();
    $this->actingAs($this->student)->get($url)->assertForbidden();
    $this->actingAs(scopeTo(userAs('instructor'), $this->org, $this->dps))->get($url)->assertForbidden();
    $this->actingAs(scopeTo(userAs('admin_branch'), $this->org, $this->ubd))->get($url)->assertNotFound();
});
