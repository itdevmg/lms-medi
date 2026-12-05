<?php

declare(strict_types=1);

use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Models\Course;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Services\OutlineService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');

    $this->admin = userAs('super_admin');
    $this->owner = scopeTo(userAs('instructor'), testOrganization(), testBranch());      // mengampu course
    $this->stranger = scopeTo(userAs('instructor'), testOrganization(), testBranch());   // instructor lain (satu cabang), tidak mengampu course ini
    $this->course = learnCourse('LC1');
    teachCourse($this->course, $this->owner);
});

function learnCourse(string $code, CourseStatus $status = CourseStatus::Published): Course
{
    $course = Course::create(['code' => $code, 'title' => "Course {$code}", 'context' => CourseContext::Academic, 'organization_id' => testOrganization()->id]);
    $course->forceFill(['status' => $status])->save();

    return $course;
}

function teachCourse(Course $course, $instructor): ClassRoom
{
    $class = ClassRoom::create(['course_id' => $course->id, 'name' => 'Angkatan 1', 'status' => 'open', 'organization_id' => $course->organization_id, 'branch_id' => testBranch()->id]);
    $class->instructors()->sync([$instructor->id]);

    return $class;
}

function makeModule(Course $course, string $title = 'Modul 1', bool $published = false, int $position = 1): CourseModule
{
    $module = (new CourseModule(['title' => $title]))->forceFill(['course_id' => $course->id, 'position' => $position, 'is_published' => $published]);
    $module->save();

    return $module;
}

function makeLesson(CourseModule $module, string $title = 'Lesson 1', bool $published = false, int $position = 1): Lesson
{
    $lesson = (new Lesson(['title' => $title]))->forceFill(['course_module_id' => $module->id, 'position' => $position, 'is_published' => $published]);
    $lesson->save();

    return $lesson;
}

function makeMaterial(Lesson $lesson, string $title = 'Materi 1', bool $published = false, int $position = 1): LearningMaterial
{
    $material = (new LearningMaterial(['type' => MaterialType::RichText, 'title' => $title, 'body' => '<p>isi</p>']))
        ->forceFill(['lesson_id' => $lesson->id, 'position' => $position, 'is_published' => $published]);
    $material->save();

    return $material;
}

// ---------------------------------------------------------------- akses

it('requires login and keeps students, staff and unrelated instructors out of content management', function (): void {
    $module = makeModule($this->course);
    $this->get("/learning/courses/{$this->course->id}")->assertRedirect('/login');

    foreach ([userAs('student'), $this->stranger] as $user) {
        // Peserta tanpa cakupan organisasi tidak melihat course sama sekali (404); pengampu lain ditolak (403).
        $this->actingAs($user)->get("/learning/courses/{$this->course->id}")->{$user->hasRole('instructor') ? 'assertForbidden' : 'assertNotFound'}();
        $this->actingAs($user)->get("/learning/courses/{$this->course->id}/modules/create")->assertForbidden();
        $this->actingAs($user)->post("/learning/courses/{$this->course->id}/modules", ['title' => 'X'])->assertForbidden();
        $this->actingAs($user)->put("/learning/modules/{$module->id}", ['title' => 'X'])->assertForbidden();
        $this->actingAs($user)->delete("/learning/modules/{$module->id}")->assertForbidden();
        $this->actingAs($user)->post("/learning/modules/{$module->id}/move", ['direction' => 'up'])->assertForbidden();
    }
    expect(CourseModule::count())->toBe(1);
});

it('lets the teaching instructor and the super admin manage, and learning.manage_all widen access', function (): void {
    $this->actingAs($this->owner)->get("/learning/courses/{$this->course->id}")->assertOk()
        ->assertInertia(fn ($page) => $page->component('Learning/Outline/Show')->where('can_manage', true));
    $this->actingAs($this->admin)->get("/learning/courses/{$this->course->id}")->assertOk();

    $this->actingAs($this->stranger)->get("/learning/courses/{$this->course->id}")->assertForbidden();
    $this->stranger->givePermissionTo('learning.manage_all');
    $this->actingAs($this->stranger)->get("/learning/courses/{$this->course->id}")->assertOk();
});

it('returns 404 for an unknown item type or id on order actions', function (): void {
    $this->actingAs($this->admin)->post('/learning/widgets/1/move', ['direction' => 'up'])->assertNotFound();
    $this->post('/learning/modules/999999/move', ['direction' => 'up'])->assertNotFound();
});

// ---------------------------------------------------------------- modul & lesson

it('adds modules at the end, unpublished by default, and records an audit entry', function (): void {
    $this->actingAs($this->owner);

    $this->post("/learning/courses/{$this->course->id}/modules", ['title' => 'Satu', 'description' => 'Deskripsi'])
        ->assertRedirect("/learning/courses/{$this->course->id}");
    $this->post("/learning/courses/{$this->course->id}/modules", ['title' => 'Dua']);

    $modules = CourseModule::orderBy('position')->get();
    expect($modules->pluck('title')->all())->toBe(['Satu', 'Dua'])
        ->and($modules->pluck('position')->all())->toBe([1, 2])
        ->and($modules->pluck('is_published')->unique()->all())->toBe([false])
        ->and(DB::table('activity_logs')->where('description', 'module.created')->count())->toBe(2);

    $this->post("/learning/courses/{$this->course->id}/modules", ['title' => ''])->assertSessionHasErrors('title');
});

it('does not trust position, publish flag or course id from input', function (): void {
    $other = learnCourse('OTH');

    $this->actingAs($this->owner)->post("/learning/courses/{$this->course->id}/modules", [
        'title' => 'Aman', 'position' => 99, 'is_published' => true, 'course_id' => $other->id,
    ])->assertRedirect();

    $module = CourseModule::firstOrFail();
    expect($module->position)->toBe(1)->and($module->is_published)->toBeFalse()->and($module->course_id)->toBe($this->course->id);
});

it('swaps positions when moving and ignores moves past the ends', function (): void {
    $a = makeModule($this->course, 'A', false, 1);
    $b = makeModule($this->course, 'B', false, 2);
    $this->actingAs($this->owner);

    $this->post("/learning/modules/{$b->id}/move", ['direction' => 'up'])->assertRedirect();
    expect($b->fresh()->position)->toBe(1)->and($a->fresh()->position)->toBe(2);

    $this->post("/learning/modules/{$b->id}/move", ['direction' => 'up']); // sudah paling atas
    expect($b->fresh()->position)->toBe(1);

    $this->post("/learning/modules/{$b->id}/move", ['direction' => 'sideways'])->assertSessionHasErrors('direction');
});

it('publishes and unpublishes with an audit trail', function (): void {
    $module = makeModule($this->course);
    $this->actingAs($this->owner);

    $this->post("/learning/modules/{$module->id}/publish", ['published' => true])->assertRedirect();
    expect($module->fresh()->is_published)->toBeTrue();
    $this->post("/learning/modules/{$module->id}/publish", ['published' => false]);

    expect($module->fresh()->is_published)->toBeFalse()
        ->and(DB::table('activity_logs')->whereIn('description', ['module.published', 'module.unpublished'])->count())->toBe(2);
});

it('blocks deleting a module with lessons or a lesson with materials, then soft deletes when empty', function (): void {
    $module = makeModule($this->course);
    $lesson = makeLesson($module);
    $material = makeMaterial($lesson);
    $this->actingAs($this->owner);

    $this->delete("/learning/modules/{$module->id}")->assertSessionHasErrors('record');
    $this->delete("/learning/lessons/{$lesson->id}")->assertSessionHasErrors('record');

    $this->delete("/learning/materials/{$material->id}")->assertRedirect();
    $this->delete("/learning/lessons/{$lesson->id}")->assertRedirect();
    $this->delete("/learning/modules/{$module->id}")->assertRedirect();

    expect(CourseModule::withTrashed()->find($module->id)->trashed())->toBeTrue()
        ->and(LearningMaterial::withTrashed()->find($material->id)->trashed())->toBeTrue();
});

it('cannot touch items of another course even when the id is known (IDOR)', function (): void {
    $otherCourse = learnCourse('OTH');
    teachCourse($otherCourse, $this->stranger);
    $module = makeModule($otherCourse);
    $lesson = makeLesson($module);
    $material = makeMaterial($lesson);
    $this->actingAs($this->owner);

    $this->get("/learning/modules/{$module->id}/edit")->assertForbidden();
    $this->put("/learning/lessons/{$lesson->id}", ['title' => 'X'])->assertForbidden();
    $this->post("/learning/lessons/{$lesson->id}/materials", ['type' => 'rich_text', 'title' => 'X', 'body' => '<p>x</p>'])->assertForbidden();
    $this->delete("/learning/materials/{$material->id}")->assertForbidden();
    $this->post("/learning/materials/{$material->id}/publish", ['published' => true])->assertForbidden();
    $this->get("/learning/materials/{$material->id}")->assertForbidden();
    $this->get("/learning/materials/{$material->id}/download")->assertForbidden();
});

// ---------------------------------------------------------------- materi: teks, tautan, video

it('sanitizes rich text before storing it', function (): void {
    $lesson = makeLesson(makeModule($this->course));
    $dirty = '<p onclick="steal()">Halo <strong>dunia</strong></p><script>alert(1)</script>'
        .'<a href="javascript:alert(1)">klik</a><a href="https://contoh.id">aman</a><img src="x" onerror="alert(1)">'
        .'<p style="color:red">gaya</p><iframe src="https://evil.test"></iframe>';

    $this->actingAs($this->owner)->post("/learning/lessons/{$lesson->id}/materials", ['type' => 'rich_text', 'title' => 'Teks', 'body' => $dirty])
        ->assertRedirect("/learning/lessons/{$lesson->id}");

    $body = LearningMaterial::firstOrFail()->body;
    expect($body)->toContain('<strong>dunia</strong>')
        ->and($body)->toContain('https://contoh.id')
        ->and($body)->not->toContain('script')
        ->and($body)->not->toContain('onclick')
        ->and($body)->not->toContain('onerror')
        ->and($body)->not->toContain('javascript:')
        ->and($body)->not->toContain('style=')
        ->and($body)->not->toContain('iframe')
        ->and($body)->not->toContain('<img');
});

it('requires non-empty rich text and keeps the body out of the audit log', function (): void {
    $lesson = makeLesson(makeModule($this->course));
    $this->actingAs($this->owner);

    $this->post("/learning/lessons/{$lesson->id}/materials", ['type' => 'rich_text', 'title' => 'Kosong', 'body' => '<script>x</script>'])->assertSessionHasErrors('body');
    $this->post("/learning/lessons/{$lesson->id}/materials", ['type' => 'rich_text', 'title' => 'Ada', 'body' => '<p>RAHASIA-ISI</p>'])->assertRedirect();

    expect(DB::table('activity_logs')->where('description', 'material.created')->value('properties'))->not->toContain('RAHASIA-ISI');
});

it('accepts only https external links and trusted video hosts', function (): void {
    $lesson = makeLesson(makeModule($this->course));
    $this->actingAs($this->owner);
    $base = "/learning/lessons/{$lesson->id}/materials";

    $this->post($base, ['type' => 'external_link', 'title' => 'L', 'url' => 'http://contoh.id'])->assertSessionHasErrors('url');
    $this->post($base, ['type' => 'external_link', 'title' => 'L', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
    $this->post($base, ['type' => 'external_link', 'title' => 'L', 'url' => 'https://contoh.id/bahan'])->assertRedirect();

    $this->post($base, ['type' => 'video', 'title' => 'V', 'url' => 'https://evil.example/watch?v=abcdefghijk'])->assertSessionHasErrors('url');
    $this->post($base, ['type' => 'video', 'title' => 'V', 'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ'])->assertRedirect();

    expect(LearningMaterial::count())->toBe(2);
});

it('exposes the embed url of a video only for trusted hosts', function (): void {
    $lesson = makeLesson(makeModule($this->course));
    $video = (new LearningMaterial(['type' => MaterialType::Video, 'title' => 'V', 'url' => 'https://youtu.be/aqz-KE-bpKQ']))
        ->forceFill(['lesson_id' => $lesson->id, 'position' => 1]);
    $video->save();

    $this->actingAs($this->owner)->get("/learning/materials/{$video->id}")
        ->assertInertia(fn ($page) => $page->component('Learning/Material/Show')->where('material.embed_url', 'https://www.youtube.com/embed/aqz-KE-bpKQ'));
});

// ---------------------------------------------------------------- upload

function pdfUpload(string $name = 'Silabus Asli.pdf', int $kb = 10): UploadedFile
{
    return UploadedFile::fake()->create($name, $kb, 'application/pdf');
}

it('stores an uploaded pdf on the private disk under a random name and keeps the original name as metadata', function (): void {
    $lesson = makeLesson(makeModule($this->course));

    $this->actingAs($this->owner)->post("/learning/lessons/{$lesson->id}/materials", ['type' => 'pdf', 'title' => 'Silabus', 'file' => pdfUpload()])
        ->assertRedirect();

    $material = LearningMaterial::firstOrFail();
    expect($material->disk)->toBe('local')
        ->and($material->original_name)->toBe('Silabus Asli.pdf')
        ->and($material->mime_type)->toBe('application/pdf')
        ->and($material->path)->toStartWith("courses/{$this->course->id}/materials/")
        ->and($material->path)->not->toContain('Silabus')
        ->and($material->path)->toEndWith('.pdf');
    Storage::disk('local')->assertExists($material->path);
    expect(public_path($material->path))->not->toBeFile();
});

it('rejects forbidden extensions, mismatched mime types, oversize files and missing files', function (): void {
    $lesson = makeLesson(makeModule($this->course));
    $this->actingAs($this->owner);
    $base = "/learning/lessons/{$lesson->id}/materials";

    $this->post($base, ['type' => 'pdf', 'title' => 'X', 'file' => UploadedFile::fake()->create('shell.php', 5, 'application/x-php')])->assertSessionHasErrors('file');
    $this->post($base, ['type' => 'pdf', 'title' => 'X', 'file' => UploadedFile::fake()->create('palsu.pdf', 5, 'text/html')])->assertSessionHasErrors('file');
    $this->post($base, ['type' => 'attachment', 'title' => 'X', 'file' => UploadedFile::fake()->create('run.exe', 5, 'application/octet-stream')])->assertSessionHasErrors('file');
    $this->post($base, ['type' => 'attachment', 'title' => 'X', 'file' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('file');

    config(['learning.max_upload_kb' => 50]);
    $this->post($base, ['type' => 'pdf', 'title' => 'X', 'file' => pdfUpload('besar.pdf', 100)])->assertSessionHasErrors('file');
    $this->post($base, ['type' => 'pdf', 'title' => 'X'])->assertSessionHasErrors('file');

    expect(LearningMaterial::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('does not accept a file for text or link materials', function (): void {
    $lesson = makeLesson(makeModule($this->course));

    $this->actingAs($this->owner)->post("/learning/lessons/{$lesson->id}/materials", [
        'type' => 'rich_text', 'title' => 'T', 'body' => '<p>x</p>', 'file' => pdfUpload(),
    ])->assertSessionHasErrors('file');
});

it('forbids changing the material type and keeps the old file when a new one replaces it', function (): void {
    $lesson = makeLesson(makeModule($this->course));
    $this->actingAs($this->owner)->post("/learning/lessons/{$lesson->id}/materials", ['type' => 'pdf', 'title' => 'V1', 'file' => pdfUpload('a.pdf')]);
    $material = LearningMaterial::firstOrFail();
    $oldPath = $material->path;

    $this->put("/learning/materials/{$material->id}", ['type' => 'document', 'title' => 'V1'])->assertSessionHasErrors('type');

    $this->put("/learning/materials/{$material->id}", ['title' => 'V2', 'file' => pdfUpload('b.pdf')])->assertRedirect();
    $material->refresh();
    expect($material->title)->toBe('V2')->and($material->path)->not->toBe($oldPath)->and($material->original_name)->toBe('b.pdf');
    Storage::disk('local')->assertExists($oldPath);   // berkas lama tidak dihapus tanpa izin
    Storage::disk('local')->assertExists($material->path);

    $this->put("/learning/materials/{$material->id}", ['title' => 'V3'])->assertRedirect();   // tanpa berkas baru: berkas tetap
    expect($material->fresh()->path)->toBe($material->path);
});

it('keeps the physical file when a material is soft deleted', function (): void {
    $lesson = makeLesson(makeModule($this->course));
    $this->actingAs($this->owner)->post("/learning/lessons/{$lesson->id}/materials", ['type' => 'pdf', 'title' => 'X', 'file' => pdfUpload()]);
    $material = LearningMaterial::firstOrFail();

    $this->delete("/learning/materials/{$material->id}")->assertRedirect();

    expect(LearningMaterial::withTrashed()->find($material->id)->trashed())->toBeTrue();
    Storage::disk('local')->assertExists($material->path);
});

// ---------------------------------------------------------------- unduh

it('serves a file only to authorized users with safe headers', function (): void {
    $lesson = makeLesson(makeModule($this->course));
    $this->actingAs($this->owner)->post("/learning/lessons/{$lesson->id}/materials", ['type' => 'pdf', 'title' => 'X', 'file' => pdfUpload()]);
    $material = LearningMaterial::firstOrFail();
    $url = "/learning/materials/{$material->id}/download";

    $response = $this->actingAs($this->owner)->get($url)->assertOk();
    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Content-Disposition'))->toContain('inline')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');

    $this->actingAs($this->admin)->get($url)->assertOk();
    $this->actingAs($this->stranger)->get($url)->assertForbidden();
    $this->actingAs(userAs('student'))->get($url)->assertNotFound();
    auth()->logout();
    $this->get($url)->assertRedirect('/login');
});

it('returns 404 when the record has no physical file', function (): void {
    $material = makeMaterial(makeLesson(makeModule($this->course)));

    $this->actingAs($this->owner)->get("/learning/materials/{$material->id}/download")->assertNotFound();
});

// ---------------------------------------------------------------- visibilitas & thumbnail

it('hides unpublished chains from non-managing readers at the service level', function (): void {
    $published = makeModule($this->course, 'Terbit', true, 1);
    $hidden = makeModule($this->course, 'Draf', false, 2);
    $okLesson = makeLesson($published, 'L ok', true, 1);
    makeLesson($published, 'L draf', false, 2);
    makeMaterial($okLesson, 'M ok', true, 1);
    $draftMaterial = makeMaterial($okLesson, 'M draf', false, 2);
    makeLesson($hidden, 'L di modul draf', true, 1);
    $service = app(OutlineService::class);

    $reader = $service->outline($this->course, false);
    $manager = $service->outline($this->course, true);

    expect(collect($reader)->pluck('title')->all())->toBe(['Terbit'])
        ->and(collect($reader[0]['lessons'])->pluck('title')->all())->toBe(['L ok'])
        ->and($reader[0]['lessons'][0]['materials_count'])->toBe(1)
        ->and(collect($manager)->pluck('title')->all())->toBe(['Terbit', 'Draf'])
        ->and($manager[0]['lessons'][0]['materials_count'])->toBe(2);

    expect(fn () => $service->material($draftMaterial, false))->toThrow(ModelNotFoundException::class);
    expect($service->material($draftMaterial, true)['title'])->toBe('M draf');
});

it('uploads a course thumbnail to private storage and serves it only to permitted users', function (): void {
    $this->actingAs($this->admin)->put("/admin/courses/{$this->course->id}", [
        'code' => 'LC1', 'title' => 'Course LC1', 'context' => 'academic', 'category_id' => '', 'organization_id' => testOrganization()->id,
        'thumbnail' => UploadedFile::fake()->image('cover.png', 40, 40),
    ])->assertRedirect('/admin/courses');

    $course = $this->course->fresh();
    expect($course->thumbnail_path)->toStartWith("courses/{$course->id}/thumbnails/")->and($course->thumbnail_path)->not->toContain('cover');
    Storage::disk('local')->assertExists($course->thumbnail_path);

    $url = "/admin/courses/{$course->id}/thumbnail";
    $this->actingAs($this->admin)->get($url)->assertOk();
    $student = scopeTo(userAs('student'));
    $this->actingAs($student)->get($url)->assertOk();        // course Published di organisasinya: boleh
    $this->actingAs(userAs('student'))->get($url)->assertNotFound(); // tanpa cakupan organisasi: tidak terlihat
    auth()->logout();
    $this->get($url)->assertRedirect('/login');

    $course->forceFill(['status' => CourseStatus::Draft])->save();
    $this->actingAs($student)->get($url)->assertForbidden();  // Draft: hanya pemegang course.view
    $this->actingAs($this->admin)->get($url)->assertOk();
});

it('rejects an invalid thumbnail and keeps the previous file on replacement', function (): void {
    $this->actingAs($this->admin);
    $payload = ['code' => 'LC1', 'title' => 'Course LC1', 'context' => 'academic', 'category_id' => '', 'organization_id' => testOrganization()->id];

    $this->put("/admin/courses/{$this->course->id}", $payload + ['thumbnail' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('thumbnail');
    $this->put("/admin/courses/{$this->course->id}", $payload + ['thumbnail' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])->assertSessionHasErrors('thumbnail');

    $this->put("/admin/courses/{$this->course->id}", $payload + ['thumbnail' => UploadedFile::fake()->image('a.png', 20, 20)]);
    $first = $this->course->fresh()->thumbnail_path;
    $this->put("/admin/courses/{$this->course->id}", $payload + ['thumbnail' => UploadedFile::fake()->image('b.jpg', 20, 20)]);

    expect($this->course->fresh()->thumbnail_path)->not->toBe($first);
    Storage::disk('local')->assertExists($first);

    $this->get("/admin/courses/{$this->course->id}/thumbnail")->assertOk();
    $none = learnCourse('NOIMG');
    $this->get("/admin/courses/{$none->id}/thumbnail")->assertNotFound();
});
