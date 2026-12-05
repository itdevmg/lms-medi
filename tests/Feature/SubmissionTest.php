<?php

declare(strict_types=1);

use App\Modules\Submission\Models\AssignmentSubmission;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
    setUpClassroomFixture();
    $this->student = enrStudent();
    enrollIn($this->class, $this->student);
});

it('lets an active participant submit text, with server-side time and version', function (): void {
    $assignment = makeAssignment();

    $this->actingAs($this->student)->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'Jawaban saya', 'submitted_at' => '2001-01-01'])
        ->assertRedirect("/my/classes/{$this->class->id}?item=assignment%3A{$assignment->id}")->assertSessionHasNoErrors();

    $submission = AssignmentSubmission::firstOrFail();
    expect($submission->version)->toBe(1)->and($submission->status->value)->toBe('submitted')
        ->and($submission->submitted_at->isToday())->toBeTrue()
        ->and($submission->branch_id)->toBe($this->dps->id)
        ->and(DB::table('activity_logs')->where('description', 'submission.created')->count())->toBe(1);
});

it('refuses people who are not active participants of the class, or unpublished assignments', function (): void {
    $assignment = makeAssignment();
    $draft = makeAssignment(['is_published' => false]);
    $pending = enrStudent();
    enrollIn($this->class, $pending, 'pending');
    $outsider = enrStudent();
    $otherBranch = enrStudent($this->ubd);

    // Satu cabang tetapi bukan peserta aktif → 403; cabang lain → tugas tidak terlihat (404).
    foreach ([[$pending, 403], [$outsider, 403], [$otherBranch, 404]] as [$person, $status]) {
        $this->actingAs($person)->get("/my/assignments/{$assignment->id}")->assertStatus($status);
        $this->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'x'])->assertStatus($status);
    }
    $this->actingAs($this->student)->get("/my/assignments/{$draft->id}")->assertForbidden();
    $this->post("/my/assignments/{$draft->id}/submissions", ['body' => 'x'])->assertForbidden();

    expect(AssignmentSubmission::count())->toBe(0);
});

it('applies the late policy: allow marks late, penalty accepts late, reject refuses', function (): void {
    $allow = makeAssignment(['due_at' => now()->subHour(), 'late_policy' => 'allow']);
    $penalty = makeAssignment(['due_at' => now()->subHour(), 'late_policy' => 'penalty', 'late_penalty_percent' => 10]);
    $reject = makeAssignment(['due_at' => now()->subHour(), 'late_policy' => 'reject']);
    $this->actingAs($this->student);

    $this->post("/my/assignments/{$allow->id}/submissions", ['body' => 'a'])->assertSessionHasNoErrors();
    $this->post("/my/assignments/{$penalty->id}/submissions", ['body' => 'a'])->assertSessionHasNoErrors();
    $this->post("/my/assignments/{$reject->id}/submissions", ['body' => 'a'])->assertSessionHasErrors('body');

    expect(AssignmentSubmission::where('assignment_id', $allow->id)->first()->status->value)->toBe('late')
        ->and(AssignmentSubmission::where('assignment_id', $penalty->id)->first()->status->value)->toBe('late')
        ->and(AssignmentSubmission::where('assignment_id', $reject->id)->count())->toBe(0);
});

it('allows one submission unless resubmit is enabled, and keeps old versions', function (): void {
    $single = makeAssignment();
    $multi = makeAssignment(['allow_resubmit' => true]);
    $this->actingAs($this->student);

    $this->post("/my/assignments/{$single->id}/submissions", ['body' => 'satu'])->assertSessionHasNoErrors();
    $this->post("/my/assignments/{$single->id}/submissions", ['body' => 'dua'])->assertSessionHasErrors('body');
    $this->post("/my/assignments/{$multi->id}/submissions", ['body' => 'v1']);
    $this->post("/my/assignments/{$multi->id}/submissions", ['body' => 'v2'])->assertSessionHasNoErrors();

    expect(AssignmentSubmission::where('assignment_id', $single->id)->count())->toBe(1)
        ->and(AssignmentSubmission::where('assignment_id', $multi->id)->orderBy('version')->pluck('body')->all())->toBe(['v1', 'v2']);
    $this->get("/my/assignments/{$multi->id}")->assertInertia(fn ($page) => $page->has('assignment.submissions', 2)->where('assignment.submissions.0.version', 2));
});

it('requires some content and a safe https link', function (): void {
    $assignment = makeAssignment(['allow_resubmit' => true]);
    $this->actingAs($this->student);

    $this->post("/my/assignments/{$assignment->id}/submissions", [])->assertSessionHasErrors('body');
    $this->post("/my/assignments/{$assignment->id}/submissions", ['url' => 'http://contoh.com'])->assertSessionHasErrors('url');
    $this->post("/my/assignments/{$assignment->id}/submissions", ['url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
    $this->post("/my/assignments/{$assignment->id}/submissions", ['url' => 'https://contoh.com/tugas'])->assertSessionHasNoErrors();

    expect(AssignmentSubmission::count())->toBe(1);
});

it('stores uploaded files privately under a random name and rejects unsafe or oversized files', function (): void {
    $assignment = makeAssignment(['allow_resubmit' => true]);
    $this->actingAs($this->student);

    $this->post("/my/assignments/{$assignment->id}/submissions", ['file' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')])->assertSessionHasErrors('file');
    $this->post("/my/assignments/{$assignment->id}/submissions", ['file' => UploadedFile::fake()->create('besar.pdf', 11000, 'application/pdf')])->assertSessionHasErrors('file');
    $this->post("/my/assignments/{$assignment->id}/submissions", ['file' => UploadedFile::fake()->image('foto.jpg', 400, 300)])->assertSessionHasNoErrors();

    $submission = AssignmentSubmission::firstOrFail();
    expect(AssignmentSubmission::count())->toBe(1)->and($submission->original_name)->toBe('foto.jpg')
        ->and($submission->path)->toStartWith("submissions/{$assignment->id}/")->and($submission->path)->not->toContain('foto')
        ->and(Storage::disk('local')->exists($submission->path))->toBeTrue();
});

it('serves a submission file only to its owner and the class managers, always as download', function (): void {
    $assignment = makeAssignment();
    $this->actingAs($this->student)->post("/my/assignments/{$assignment->id}/submissions", ['file' => UploadedFile::fake()->create('jawaban.pdf', 50, 'application/pdf')]);
    $url = '/submissions/'.AssignmentSubmission::firstOrFail()->id.'/file';
    $classmate = enrStudent();
    enrollIn($this->class, $classmate);
    $strangerTeacher = scopeTo(userAs('instructor'), $this->org, $this->dps);

    $response = $this->actingAs($this->student)->get($url)->assertOk();
    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Content-Disposition'))->toContain('attachment');
    $this->actingAs($this->teacher)->get($url)->assertOk();
    $this->actingAs($this->adminDps)->get($url)->assertOk();
    $this->actingAs($classmate)->get($url)->assertForbidden();
    $this->actingAs($strangerTeacher)->get($url)->assertForbidden();
    $this->actingAs(scopeTo(userAs('admin_branch'), $this->org, $this->ubd))->get($url)->assertNotFound();
    auth()->logout();
    $this->get($url)->assertRedirect('/login');
});

it('lets class managers review submissions, but no student or unrelated instructor', function (): void {
    $assignment = makeAssignment();
    $other = enrStudent();
    enrollIn($this->class, $other);
    $this->actingAs($this->student)->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'a']);
    $this->actingAs($other)->post("/my/assignments/{$assignment->id}/submissions", ['body' => 'b']);
    $url = "/admin/assignments/{$assignment->id}/submissions";

    $this->actingAs($this->teacher)->get($url)->assertOk()->assertInertia(fn ($page) => $page->component('Submission/Review/Index')->where('items.total', 2));
    $this->actingAs($this->adminDps)->get($url)->assertOk();
    $this->actingAs($this->student)->get($url)->assertForbidden();
    $this->actingAs(scopeTo(userAs('instructor'), $this->org, $this->dps))->get($url)->assertForbidden();
    $this->actingAs(scopeTo(userAs('admin_branch'), $this->org, $this->ubd))->get($url)->assertNotFound();
});

it('shows a participant only their own assignments and statuses', function (): void {
    $mine = makeAssignment(['title' => 'Milik kelas ini']);
    makeAssignment(['title' => 'Belum terbit', 'is_published' => false]);
    $otherClass = enrClass($this->course, 'Kelas B', $this->dps, [$this->teacher]);
    makeAssignment(['class_id' => $otherClass->id, 'title' => 'Kelas lain']);
    $this->actingAs($this->student)->post("/my/assignments/{$mine->id}/submissions", ['body' => 'a']);

    $this->get('/my/assignments')->assertOk()->assertInertia(fn ($page) => $page->component('Submission/Mine/Index')
        ->has('assignments', 1)->where('assignments.0.title', 'Milik kelas ini')->where('assignments.0.status', 'submitted'));
    $this->actingAs($this->teacher)->get('/my/assignments')->assertForbidden();
});
