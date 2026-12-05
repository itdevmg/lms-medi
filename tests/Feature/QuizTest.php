<?php

declare(strict_types=1);

use App\Modules\Course\Enums\CourseContext;
use App\Modules\Quiz\Models\Quiz;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();
    $this->questions = [makeQuestion($this->course, body: 'S1'), makeQuestion($this->course, body: 'S2'), makeQuestion($this->course, body: 'S3')];
});

function quizPayload(array $over = []): array
{
    return array_merge([
        'class_id' => test()->class->id, 'title' => 'Kuis 1', 'instructions' => '', 'time_limit_min' => 20, 'max_attempts' => 2, 'passing_score' => 70,
        'available_from' => '2026-12-01T08:00', 'available_until' => '2026-12-01T10:00', 'shuffle_questions' => '1', 'shuffle_options' => '1',
        'questions_per_attempt' => 2, 'is_published' => '1', 'question_ids' => array_map(fn ($q) => $q->id, test()->questions),
    ], $over);
}

it('lets the teaching instructor create a quiz from the course bank', function (): void {
    $this->actingAs($this->teacher)->post('/admin/quizzes', quizPayload())->assertRedirect('/admin/quizzes')->assertSessionHasNoErrors();

    $quiz = Quiz::firstOrFail();
    expect($quiz->organization_id)->toBe($this->org->id)->and($quiz->branch_id)->toBe($this->dps->id)
        ->and($quiz->created_by)->toBe($this->teacher->id)->and($quiz->questions()->count())->toBe(3)
        ->and($quiz->questions_per_attempt)->toBe(2)->and($quiz->time_limit_min)->toBe(20);

    $this->get('/admin/quizzes')->assertOk()->assertInertia(fn ($page) => $page->where('items.total', 1)->where('items.data.0.question_count', 3));
});

it('validates quiz rules and the question set', function (): void {
    $otherCourse = enrCourse('PHT101', CourseContext::Academic);
    $foreign = makeQuestion($otherCourse);
    $this->actingAs($this->teacher);

    $this->post('/admin/quizzes', quizPayload(['question_ids' => [$foreign->id]]))->assertSessionHasErrors('question_ids');
    $this->post('/admin/quizzes', quizPayload(['question_ids' => []]))->assertSessionHasErrors('question_ids');
    $this->post('/admin/quizzes', quizPayload(['questions_per_attempt' => 9]))->assertSessionHasErrors('questions_per_attempt');
    $this->post('/admin/quizzes', quizPayload(['available_until' => '2026-12-01T07:00']))->assertSessionHasErrors('available_until');
    $this->post('/admin/quizzes', quizPayload(['max_attempts' => 0]))->assertSessionHasErrors('max_attempts');
    $this->post('/admin/quizzes', quizPayload(['question_ids' => [], 'is_published' => '0', 'questions_per_attempt' => '']))->assertSessionHasNoErrors();

    expect(Quiz::count())->toBe(1);
});

it('keeps other instructors, other branches, and students away from quiz management', function (): void {
    $this->actingAs($this->teacher)->post('/admin/quizzes', quizPayload());
    $quiz = Quiz::firstOrFail();
    $stranger = scopeTo(userAs('instructor'), $this->org, $this->dps);
    $adminUbd = scopeTo(userAs('admin_branch'), $this->org, $this->ubd);
    $update = quizPayload();
    unset($update['class_id']);

    $this->actingAs($stranger)->post('/admin/quizzes', quizPayload())->assertForbidden();
    $this->get("/admin/quizzes/{$quiz->id}/edit")->assertForbidden();
    $this->put("/admin/quizzes/{$quiz->id}", $update)->assertForbidden();
    $this->delete("/admin/quizzes/{$quiz->id}")->assertForbidden();
    $this->get("/admin/quizzes/question-options?class_id={$this->class->id}")->assertForbidden();

    $this->actingAs($adminUbd)->get("/admin/quizzes/{$quiz->id}/edit")->assertNotFound();
    $this->get("/admin/quizzes/question-options?class_id={$this->class->id}")->assertNotFound();

    $student = enrStudent();
    enrollIn($this->class, $student);
    $this->actingAs($student)->get('/admin/quizzes')->assertForbidden();
    $this->post('/admin/quizzes', quizPayload())->assertForbidden();
});

it('lets a branch admin manage quizzes of the branch', function (): void {
    $this->actingAs($this->adminDps)->post('/admin/quizzes', quizPayload())->assertSessionHasNoErrors();

    expect(Quiz::count())->toBe(1);
});

it('searches only the bank of the class course', function (): void {
    $otherCourse = enrCourse('PHT101', CourseContext::Academic);
    makeQuestion($otherCourse, body: 'Soal course lain');

    $this->actingAs($this->teacher)->getJson("/admin/quizzes/question-options?class_id={$this->class->id}&q=S2")
        ->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/admin/quizzes/question-options?class_id={$this->class->id}")->assertJsonCount(3, 'data');
});

it('locks exam-affecting settings once someone has taken the quiz, but title stays editable', function (): void {
    $quiz = makeQuiz($this->class, $this->questions, ['time_limit_min' => 20, 'max_attempts' => 2]);
    $student = enrStudent();
    enrollIn($this->class, $student);
    $this->actingAs($student)->post("/my/quizzes/{$quiz->id}/start")->assertRedirect();

    $update = quizPayload(['question_ids' => array_map(fn ($q) => $q->id, $this->questions), 'questions_per_attempt' => '', 'available_from' => '', 'available_until' => '']);
    unset($update['class_id']);

    $update['time_limit_min'] = 30;
    $this->actingAs($this->teacher)->put("/admin/quizzes/{$quiz->id}", $update)->assertSessionHasErrors('time_limit_min');
    $update['time_limit_min'] = 20;
    $update['title'] = 'Judul baru';
    $this->put("/admin/quizzes/{$quiz->id}", $update)->assertSessionHasNoErrors();

    expect($quiz->fresh()->title)->toBe('Judul baru');
});
