<?php

declare(strict_types=1);

use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Learning\Models\LearningMaterial;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
    setUpClassroomFixture();
    $this->content = enrContent($this->course);
    $this->student = enrStudent();
    $this->enrollment = enrollIn($this->class, $this->student);
    $this->assignment = makeAssignment();
    $this->quiz = makeQuiz($this->class, [makeQuestion($this->course)]);
    $this->url = "/my/classes/{$this->class->id}";
});

it('keeps reading access after the enrollment is completed, but stops new work', function (): void {
    $this->enrollment->forceFill(['status' => 'completed'])->save();
    $this->actingAs($this->student);

    $this->get($this->url)->assertOk();
    $this->get("/learning/materials/{$this->content['core']->id}")->assertOk();
    $this->get('/my/courses')->assertInertia(fn ($page) => $page->where('courses.0.can_open', true));
    $this->post("/my/assignments/{$this->assignment->id}/submissions", ['body' => 'x'])->assertForbidden();
    $this->post("/my/quizzes/{$this->quiz->id}/start")->assertForbidden();
    $this->get('/my/assignments')->assertInertia(fn ($page) => $page->has('assignments', 0));
});

it('hides access after the access window (data is kept)', function (): void {
    $this->enrollment->forceFill(['access_expires_at' => now()->subDay()])->save();
    $this->actingAs($this->student);

    $this->get('/my/courses')->assertInertia(fn ($page) => $page->has('courses', 0));
    $this->get($this->url)->assertForbidden();
    $this->get("/learning/materials/{$this->content['core']->id}")->assertForbidden();
    $this->post("/my/assignments/{$this->assignment->id}/submissions", ['body' => 'x'])->assertForbidden();
    expect(Enrollment::count())->toBe(1); // data tidak dihapus
});

it('shows a class of a future academic year as locked, then opens it automatically', function (): void {
    $future = AcademicYear::create(['name' => '2027/2028', 'start_date' => now()->addMonths(3)->toDateString(), 'end_date' => now()->addMonths(15)->toDateString()]);
    $semester = Semester::create(['academic_year_id' => $future->id, 'name' => 'Ganjil', 'start_date' => $future->start_date, 'end_date' => now()->addMonths(9)->toDateString()]);
    $this->class->forceFill(['semester_id' => $semester->id])->save();
    $this->actingAs($this->student);

    $this->get('/my/courses')->assertInertia(fn ($page) => $page->where('courses.0.locked', true)->where('courses.0.can_open', false)->where('courses.0.opens_on', $future->start_date->toDateString()));
    $this->get($this->url)->assertForbidden();
    $this->post("/my/assignments/{$this->assignment->id}/submissions", ['body' => 'x'])->assertForbidden();

    $this->travelTo(now()->addMonths(4));
    $this->get('/my/courses')->assertInertia(fn ($page) => $page->where('courses.0.locked', false)->where('courses.0.can_open', true));
    $this->get($this->url)->assertOk();
});

it('keeps past academic years readable (semester change never resets)', function (): void {
    $past = AcademicYear::create(['name' => '2025/2026', 'start_date' => now()->subMonths(8)->toDateString(), 'end_date' => now()->addMonths(4)->toDateString()]);
    $semester = Semester::create(['academic_year_id' => $past->id, 'name' => 'Genap', 'start_date' => $past->start_date, 'end_date' => now()->subMonth()->toDateString()]);
    $this->class->forceFill(['semester_id' => $semester->id])->save();

    $this->actingAs($this->student)->get($this->url)->assertOk();
});

it('accepts only text document formats for downloadable material, rejecting Excel, archives and images', function (): void {
    $lesson = $this->content['lesson'];
    $this->actingAs($this->teacher);
    $this->teacher->givePermissionTo('learning.manage_all');
    $send = fn (string $type, UploadedFile $file) => $this->post("/learning/lessons/{$lesson->id}/materials", ['type' => $type, 'title' => 'M', 'file' => $file, 'class_id' => 'core']);

    $send('document', UploadedFile::fake()->create('data.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))->assertSessionHasErrors('file');
    $send('document', UploadedFile::fake()->create('data.xls', 10, 'application/vnd.ms-excel'))->assertSessionHasErrors('file');
    $send('attachment', UploadedFile::fake()->create('berkas.zip', 10, 'application/zip'))->assertSessionHasErrors('file');
    $send('attachment', UploadedFile::fake()->image('foto.jpg'))->assertSessionHasErrors('file');
    $send('document', UploadedFile::fake()->create('materi.pptx', 10, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'))->assertSessionHasNoErrors();
    $send('document', UploadedFile::fake()->create('materi.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'))->assertSessionHasNoErrors();
    $send('pdf', UploadedFile::fake()->create('materi.pdf', 10, 'application/pdf'))->assertSessionHasNoErrors();

    expect(LearningMaterial::where('title', 'M')->count())->toBe(3);
});

it('rejects Excel in student submissions but still takes camera photos', function (): void {
    $this->actingAs($this->student);

    $this->post("/my/assignments/{$this->assignment->id}/submissions", ['file' => UploadedFile::fake()->create('nilai.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')])->assertSessionHasErrors('file');
    $this->post("/my/assignments/{$this->assignment->id}/submissions", ['file' => UploadedFile::fake()->image('foto.jpg')])->assertSessionHasNoErrors();
});
