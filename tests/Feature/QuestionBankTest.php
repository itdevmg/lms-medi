<?php

declare(strict_types=1);

use App\Modules\Question\Models\Question;
use App\Modules\Question\Models\QuestionOption;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();
});

function questionPayload(array $over = []): array
{
    return array_merge([
        'course_id' => test()->course->id, 'type' => 'multiple_choice', 'body' => 'Apa kepanjangan FO?', 'points' => 2,
        'options' => [['body' => 'Front Office', 'is_correct' => true], ['body' => 'Food Order', 'is_correct' => false]],
    ], $over);
}

it('lets the teaching instructor add each question type', function (): void {
    $this->actingAs($this->teacher);

    $this->post('/admin/questions', questionPayload())->assertRedirect('/admin/questions')->assertSessionHasNoErrors();
    $this->post('/admin/questions', questionPayload(['type' => 'true_false', 'body' => 'Hotel bintang 5 selalu resort.', 'options' => [], 'tf_correct' => 'false']))->assertSessionHasNoErrors();
    $this->post('/admin/questions', questionPayload(['type' => 'short_answer', 'body' => 'Singkatan FO?', 'options' => [['body' => 'front office'], ['body' => 'FO']]]))->assertSessionHasNoErrors();
    $this->post('/admin/questions', questionPayload(['type' => 'essay', 'body' => 'Jelaskan alur check-in.', 'options' => []]))->assertSessionHasNoErrors();

    $mc = Question::where('type', 'multiple_choice')->firstOrFail();
    expect(Question::count())->toBe(4)
        ->and($mc->created_by)->toBe($this->teacher->id)
        ->and($mc->organization_id)->toBe($this->org->id)
        ->and($mc->options()->where('is_correct', true)->value('body'))->toBe('Front Office')
        ->and(Question::where('type', 'true_false')->first()->options()->where('is_correct', true)->value('body'))->toBe('Salah')
        ->and(Question::where('type', 'short_answer')->first()->options()->count())->toBe(2)
        ->and(Question::where('type', 'essay')->first()->options()->count())->toBe(0);
});

it('validates answer keys per question type', function (): void {
    $this->actingAs($this->teacher);
    $two = [['body' => 'A', 'is_correct' => true], ['body' => 'B', 'is_correct' => true]];

    $this->post('/admin/questions', questionPayload(['options' => $two]))->assertSessionHasErrors('options');
    $this->post('/admin/questions', questionPayload(['options' => [['body' => 'A', 'is_correct' => true]]]))->assertSessionHasErrors('options');
    $this->post('/admin/questions', questionPayload(['options' => [['body' => 'A', 'is_correct' => true], ['body' => 'a', 'is_correct' => false]]]))->assertSessionHasErrors('options');
    $this->post('/admin/questions', questionPayload(['options' => [['body' => 'A', 'is_correct' => true], ['body' => '', 'is_correct' => false]]]))->assertSessionHasErrors('options');
    $this->post('/admin/questions', questionPayload(['type' => 'true_false', 'options' => [], 'tf_correct' => null]))->assertSessionHasErrors('options');
    $this->post('/admin/questions', questionPayload(['type' => 'short_answer', 'options' => []]))->assertSessionHasErrors('options');
    $this->post('/admin/questions', questionPayload(['points' => 0]))->assertSessionHasErrors('points');

    expect(Question::count())->toBe(0);
});

it('keeps the bank away from people who do not manage the course', function (): void {
    $stranger = scopeTo(userAs('instructor'), $this->org, $this->dps); // tidak mengampu class course ini
    $this->actingAs($stranger)->post('/admin/questions', questionPayload())->assertForbidden();

    $this->actingAs($this->adminDps)->get('/admin/questions')->assertForbidden(); // admin cabang tidak memegang izin bank soal
    $student = enrStudent();
    enrollIn($this->class, $student);
    $this->actingAs($student)->get('/admin/questions')->assertForbidden();

    $this->actingAs($this->teacher)->post('/admin/questions', questionPayload());
    $this->actingAs($stranger)->get('/admin/questions')->assertOk()->assertInertia(fn ($page) => $page->where('items.total', 0));
    expect(Question::count())->toBe(1);
});

it('lets only the author (or a core manager) edit or delete a question', function (): void {
    $colleague = scopeTo(userAs('instructor'), $this->org, $this->dps);
    $this->class->instructors()->attach($colleague->id);
    $question = makeQuestion($this->course, creator: $this->teacher);
    $payload = questionPayload();
    unset($payload['course_id'], $payload['type']);

    $this->actingAs($colleague)->get("/admin/questions/{$question->id}/edit")->assertForbidden();
    $this->put("/admin/questions/{$question->id}", $payload)->assertForbidden();
    $this->delete("/admin/questions/{$question->id}")->assertForbidden();

    $this->actingAs($this->teacher)->get("/admin/questions/{$question->id}/edit")->assertOk();
    $this->actingAs($this->admin)->get("/admin/questions/{$question->id}/edit")->assertOk();
});

it('replaces options on edit without hard-deleting the old ones, and cannot change type or course', function (): void {
    $question = makeQuestion($this->course, creator: $this->teacher);
    $payload = questionPayload(['body' => 'Diubah', 'options' => [['body' => 'Baru 1', 'is_correct' => false], ['body' => 'Baru 2', 'is_correct' => true]]]);
    $this->actingAs($this->teacher)->put("/admin/questions/{$question->id}", $payload)->assertSessionHasErrors(['course_id', 'type']);

    unset($payload['course_id'], $payload['type']);
    $this->put("/admin/questions/{$question->id}", $payload)->assertRedirect('/admin/questions');

    expect($question->fresh()->body)->toBe('Diubah')
        ->and($question->options()->pluck('body')->all())->toBe(['Baru 1', 'Baru 2'])
        ->and(QuestionOption::withTrashed()->where('question_id', $question->id)->count())->toBe(5);
});

it('locks a question once it is part of a quiz', function (): void {
    $question = makeQuestion($this->course, creator: $this->teacher);
    makeQuiz($this->class, [$question]);
    $payload = questionPayload();
    unset($payload['course_id'], $payload['type']);

    $this->actingAs($this->teacher)->put("/admin/questions/{$question->id}", $payload)->assertSessionHasErrors('body');
    $this->delete("/admin/questions/{$question->id}")->assertSessionHasErrors('record');

    expect(Question::count())->toBe(1)->and($question->fresh()->body)->toBe('Soal?');
});

it('soft-deletes an unused question', function (): void {
    $question = makeQuestion($this->course, creator: $this->teacher);

    $this->actingAs($this->teacher)->delete("/admin/questions/{$question->id}")->assertRedirect('/admin/questions');

    expect(Question::count())->toBe(0)->and(Question::withTrashed()->count())->toBe(1);
});
