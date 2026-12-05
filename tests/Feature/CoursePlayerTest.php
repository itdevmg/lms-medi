<?php

declare(strict_types=1);

use App\Modules\Course\Enums\CourseContext;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Submission\Models\AssignmentSubmission;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();
    $this->content = enrContent($this->course, $this->class);
    $this->week1 = $this->content['module'];
    $this->student = enrStudent();
    enrollIn($this->class, $this->student);
    $this->question = makeQuestion($this->course);
    $this->quiz = makeQuiz($this->class, [$this->question], ['course_module_id' => $this->week1->id, 'title' => 'Kuis Week 1', 'passing_score' => 70]);
});

function completeAllMaterials(): void
{
    foreach ([test()->content['core'], test()->content['local']] as $material) {
        test()->actingAs(test()->student)->post('/my/classes/'.test()->class->id."/materials/{$material->id}/complete");
    }
}

it('lays out weeks with materials first and the closing quiz last, with progress', function (): void {
    $this->actingAs($this->student)->get("/my/classes/{$this->class->id}")->assertOk()->assertInertia(fn ($page) => $page
        ->component('Learner/Player')
        ->has('weeks', 1)->where('weeks.0.number', 1)
        ->where('weeks.0.total', 3) // materi inti + materi lokal kelas ini + quiz
        ->where('weeks.0.items.2.kind', 'quiz')->where('weeks.0.items.2.title', 'Kuis Week 1')
        ->where('progress', ['done' => 0, 'total' => 3, 'percent' => 0, 'status' => 'not_started', 'new_items' => 0])
        ->where('current.key', "material:{$this->content['core']->id}")->where('current.prev', null));
});

it('marks a material complete idempotently and moves on, updating the progress', function (): void {
    $core = $this->content['core'];
    $this->actingAs($this->student);

    $this->post("/my/classes/{$this->class->id}/materials/{$core->id}/complete", ['next' => "material:{$this->content['local']->id}"])
        ->assertRedirect("/my/classes/{$this->class->id}?item=material%3A{$this->content['local']->id}");
    $this->post("/my/classes/{$this->class->id}/materials/{$core->id}/complete")->assertRedirect();

    expect(DB::table('material_completions')->count())->toBe(1);
    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('progress.percent', 33)->where('weeks.0.items.0.done', true)->where('current.key', "material:{$this->content['local']->id}"));
});

it('counts a quiz as done only when passed, and explains a failed or pending attempt', function (): void {
    completeAllMaterials();
    takeQuiz($this->quiz, [$this->question->id => optionId($this->question, false)]);
    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('weeks.0.items.2.done', false)->where('weeks.0.items.2.group', 'Belum lulus')->where('progress.done', 2));

    $this->quiz->forceFill(['max_attempts' => 2])->save();
    takeQuiz($this->quiz, [$this->question->id => optionId($this->question, true)]);
    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('weeks.0.items.2.done', true)->where('weeks.0.items.2.group', null)->where('progress.done', 3));
});

it('shows only visible material: unpublished, and local material of other classes, stay out', function (): void {
    $other = enrClass($this->course, 'Kelas B', $this->dps, [$this->teacher]);
    $theirs = new LearningMaterial(['type' => MaterialType::RichText, 'title' => 'Lokal B', 'body' => '<p>b</p>']);
    $theirs->forceFill(['lesson_id' => $this->content['lesson']->id, 'position' => 3, 'is_published' => true, 'class_id' => $other->id])->save();
    $hidden = new LearningMaterial(['type' => MaterialType::RichText, 'title' => 'Draf', 'body' => '<p>d</p>']);
    $hidden->forceFill(['lesson_id' => $this->content['lesson']->id, 'position' => 4, 'is_published' => false])->save();
    $this->actingAs($this->student);

    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('weeks.0.total', 3));
    $this->get("/my/classes/{$this->class->id}?item=material:{$theirs->id}")->assertInertia(fn ($page) => $page->where('current.key', "material:{$this->content['core']->id}")); // item tak valid → default
    $this->post("/my/classes/{$this->class->id}/materials/{$theirs->id}/complete")->assertNotFound();
    $this->post("/my/classes/{$this->class->id}/materials/{$hidden->id}/complete")->assertNotFound();
    expect(DB::table('material_completions')->count())->toBe(0);
});

it('requires an active enrollment in that very class', function (): void {
    $pending = enrStudent();
    enrollIn($this->class, $pending, 'pending');
    $outsider = enrStudent();
    $otherBranch = enrStudent($this->ubd);

    foreach ([[$pending, 403], [$outsider, 403], [$otherBranch, 404]] as [$person, $status]) {
        $this->actingAs($person)->get("/my/classes/{$this->class->id}")->assertStatus($status);
        $this->post("/my/classes/{$this->class->id}/materials/{$this->content['core']->id}/complete")->assertStatus($status);
    }
    $this->actingAs($this->teacher)->get("/my/classes/{$this->class->id}")->assertForbidden();

    expect(DB::table('material_completions')->count())->toBe(0);
});

it('shows progress on the course cards of My Courses', function (): void {
    $this->actingAs($this->student)->post("/my/classes/{$this->class->id}/materials/{$this->content['core']->id}/complete");

    $this->get('/my/courses')->assertInertia(fn ($page) => $page->where('courses.0.class_id', $this->class->id)->where('courses.0.progress.percent', 33));
});

it('lets a quiz be placed at the end of a week of its own course only', function (): void {
    $otherCourse = enrCourse('PHT101', CourseContext::Academic);
    $foreignModule = (new CourseModule(['title' => 'M']))->forceFill(['course_id' => $otherCourse->id, 'position' => 1, 'is_published' => true]);
    $foreignModule->save();
    $payload = ['class_id' => $this->class->id, 'title' => 'K', 'max_attempts' => 1, 'passing_score' => 70, 'shuffle_questions' => '1', 'shuffle_options' => '1', 'is_published' => '0', 'question_ids' => []];

    $this->actingAs($this->teacher)->post('/admin/quizzes', $payload + ['course_module_id' => $foreignModule->id])->assertSessionHasErrors('course_module_id');
    $this->post('/admin/quizzes', $payload + ['course_module_id' => $this->week1->id])->assertSessionHasNoErrors();
    $this->post('/admin/quizzes', ['title' => 'Lepas'] + $payload + ['course_module_id' => 'none'])->assertSessionHasNoErrors();

    expect(Quiz::where('title', 'K')->value('course_module_id'))->toBe($this->week1->id)
        ->and(Quiz::where('title', 'Lepas')->value('course_module_id'))->toBeNull();
});

it('puts assignments in their week (or the loose section) and counts them when handed in and not returned', function (): void {
    $inWeek = makeAssignment(['title' => 'Tugas Week 1', 'course_module_id' => $this->week1->id, 'allow_resubmit' => true]);
    makeAssignment(['title' => 'Tugas lepas']);
    $this->actingAs($this->student);

    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page
        ->where('weeks.0.total', 4)->where('weeks.0.items.3.kind', 'assignment')->where('weeks.0.items.3.title', 'Tugas Week 1')
        ->where('weeks.1.title', 'Tugas & quiz')->where('weeks.1.items.0.title', 'Tugas lepas')->where('progress.total', 5));

    $this->post("/my/assignments/{$inWeek->id}/submissions", ['body' => 'jawaban']);
    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('weeks.0.items.3.done', true)->where('progress.done', 1));

    $submission = AssignmentSubmission::firstOrFail();
    $this->actingAs($this->teacher)->put("/admin/submissions/{$submission->id}/grade", ['score' => 40, 'return_for_revision' => '1']);
    $this->actingAs($this->student)->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('weeks.0.items.3.done', false)->where('weeks.0.items.3.group', 'Perlu revisi')->where('progress.done', 0));
});

it('keeps the completed status when new items are added later, only showing them as new', function (): void {
    $this->quiz->forceFill(['is_published' => false])->save();
    $this->actingAs($this->student)->post("/my/classes/{$this->class->id}/materials/{$this->content['core']->id}/complete");
    $this->post("/my/classes/{$this->class->id}/materials/{$this->content['local']->id}/complete");
    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('progress.status', 'completed')->where('progress.new_items', 0));

    $extra = new LearningMaterial(['type' => MaterialType::RichText, 'title' => 'Materi baru', 'body' => '<p>b</p>']);
    $extra->forceFill(['lesson_id' => $this->content['lesson']->id, 'position' => 9, 'is_published' => true])->save();

    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('progress.percent', 67)->where('progress.status', 'completed')->where('progress.new_items', 1));
});

it('shows the quiz inside the player, and returns there after the exam', function (): void {
    completeAllMaterials();
    $url = "/my/classes/{$this->class->id}?item=quiz:{$this->quiz->id}";

    $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->component('Learner/Player')
        ->where('current.key', "quiz:{$this->quiz->id}")->where('quiz.title', 'Kuis Week 1')->where('quiz.can_start', true)->where('quiz.max_attempts', 1)->where('material', null));

    $attempt = takeQuiz($this->quiz, [$this->question->id => optionId($this->question, true)]);
    $this->post("/my/attempts/{$attempt->id}/submit")->assertRedirect("/my/classes/{$this->class->id}?item=quiz%3A{$this->quiz->id}");
    $this->get($url)->assertInertia(fn ($page) => $page->has('quiz.attempts', 1)->where('quiz.can_start', false));
});

it('does not let a completed participant start a quiz from the player, and hides quizzes of other classes', function (): void {
    completeAllMaterials();
    Enrollment::where('user_id', $this->student->id)->update(['status' => 'completed']);
    $other = enrClass($this->course, 'Kelas B', $this->dps, [$this->teacher]);
    $foreign = makeQuiz($other, [$this->question], ['title' => 'Kuis kelas lain']);
    $this->actingAs($this->student);

    $this->get("/my/classes/{$this->class->id}?item=quiz:{$this->quiz->id}")->assertInertia(fn ($page) => $page->where('quiz.can_start', false));
    $this->get("/my/classes/{$this->class->id}?item=quiz:{$foreign->id}")->assertInertia(fn ($page) => $page->where('quiz.title', 'Kuis Week 1')); // item tak valid → kembali ke item sendiri
});

// --- Akses berurutan & tugas di dalam pemutar ---

it('locks the next week until every material of the previous week is done, on the server too', function (): void {
    $week2 = (new CourseModule(['title' => 'Etika']))->forceFill(['course_id' => $this->course->id, 'position' => 2, 'is_published' => true]);
    $week2->save();
    $lesson2 = (new Lesson(['title' => 'L2']))->forceFill(['course_module_id' => $week2->id, 'position' => 1, 'is_published' => true]);
    $lesson2->save();
    $m2 = new LearningMaterial(['type' => MaterialType::RichText, 'title' => 'Materi Week 2', 'body' => '<p>w2</p>']);
    $m2->forceFill(['lesson_id' => $lesson2->id, 'position' => 1, 'is_published' => true])->save();
    $this->actingAs($this->student);

    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('weeks.1.items.0.locked', true)->where('weeks.1.items.0.lock_reason', 'Selesaikan materi Week 1 dahulu.')->where('weeks.0.items.0.locked', false)->where('weeks.0.items.2.locked', true)); // quiz week 1 menunggu materinya
    $this->get("/my/classes/{$this->class->id}?item=material:{$m2->id}")->assertRedirect("/my/classes/{$this->class->id}")->assertSessionHas('warning');
    $this->get("/learning/materials/{$m2->id}")->assertForbidden();
    $this->get("/learning/materials/{$m2->id}/download")->assertForbidden();
    $this->get("/learning/lessons/{$lesson2->id}")->assertForbidden();
    $this->post("/my/quizzes/{$this->quiz->id}/start")->assertSessionHasErrors('quiz');

    completeAllMaterials();
    $this->get("/my/classes/{$this->class->id}")->assertInertia(fn ($page) => $page->where('weeks.1.items.0.locked', false)->where('weeks.0.items.2.locked', false));
    $this->get("/learning/materials/{$m2->id}")->assertOk();
    $this->post("/my/quizzes/{$this->quiz->id}/start")->assertSessionHasNoErrors();
});

it('never locks managers, and can be switched off', function (): void {
    $week2 = (new CourseModule(['title' => 'Etika']))->forceFill(['course_id' => $this->course->id, 'position' => 2, 'is_published' => true]);
    $week2->save();
    $lesson2 = (new Lesson(['title' => 'L2']))->forceFill(['course_module_id' => $week2->id, 'position' => 1, 'is_published' => true]);
    $lesson2->save();
    $m2 = new LearningMaterial(['type' => MaterialType::RichText, 'title' => 'Materi Week 2', 'body' => '<p>w2</p>']);
    $m2->forceFill(['lesson_id' => $lesson2->id, 'position' => 1, 'is_published' => true])->save();

    $this->actingAs($this->teacher)->get("/learning/materials/{$m2->id}")->assertOk();
    config(['learning.sequential_access' => false]);
    $this->actingAs($this->student)->get("/learning/materials/{$m2->id}")->assertOk();
});

it('shows the assignment inside the player after the quiz, submits there, and stays in the player', function (): void {
    $assignment = makeAssignment(['title' => 'Tugas Week 1', 'course_module_id' => $this->week1->id]);
    $this->actingAs($this->student);

    $this->get("/my/classes/{$this->class->id}?item=assignment:{$assignment->id}")->assertOk()->assertInertia(fn ($page) => $page
        ->component('Learner/Player')->where('assignment.title', 'Tugas Week 1')->where('assignment.can_submit', true)->where('quiz', null)->where('material', null));

    $this->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'jawaban'])->assertRedirect("/my/classes/{$this->class->id}?item=assignment%3A{$assignment->id}");
    $this->get("/my/classes/{$this->class->id}?item=assignment:{$assignment->id}")->assertInertia(fn ($page) => $page->has('assignment.submissions', 1)->where('assignment.can_submit', false));
});

it('locks assignments of a locked week, and does not let a completed participant submit from the player', function (): void {
    $week2 = (new CourseModule(['title' => 'Etika']))->forceFill(['course_id' => $this->course->id, 'position' => 2, 'is_published' => true]);
    $week2->save();
    $locked = makeAssignment(['title' => 'Tugas Week 2', 'course_module_id' => $week2->id]);
    $this->actingAs($this->student);

    $this->post("/my/assignments/{$locked->id}/submissions", ['body' => 'x'])->assertSessionHasErrors('body');

    completeAllMaterials();
    Enrollment::where('user_id', $this->student->id)->update(['status' => 'completed']);
    $this->get("/my/classes/{$this->class->id}?item=assignment:{$locked->id}")->assertInertia(fn ($page) => $page->where('assignment.can_submit', false));
});
