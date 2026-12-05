<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Attempt\Services\QuizPassing;
use App\Modules\Enrollment\Models\Enrollment;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
});

// --- K1: akun admin bawaan di produksi ---

it('refuses to seed the default admin credentials in production', function (): void {
    app()->detectEnvironment(fn () => 'production');
    config(['seeding.admin_email' => 'admin@gmail.com', 'seeding.admin_password' => 'admin123']);

    expect(fn () => (new DatabaseSeeder)->run())->toThrow(RuntimeException::class);
    expect(User::where('email', 'admin@gmail.com')->exists())->toBeFalse();
});

it('seeds a production admin only with strong env credentials and forces a password change', function (): void {
    app()->detectEnvironment(fn () => 'production');
    config(['seeding.admin_email' => 'ict@medi.example', 'seeding.admin_password' => 'Sangat-Rahasia-2026!']);

    (new DatabaseSeeder)->run();

    $admin = User::where('email', 'ict@medi.example')->firstOrFail();
    expect($admin->must_change_password)->toBeTrue()->and($admin->hasRole('super_admin'))->toBeTrue();
});

// --- K2: header keamanan ---

it('sends security headers on web responses', function (): void {
    $response = $this->get('/login');

    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($response->headers->get('Content-Security-Policy-Report-Only'))->toContain("frame-ancestors 'self'")->toContain('https://www.youtube.com')->toContain("object-src 'none'");
});

// --- K3: pembatasan per akun, bukan hanya per IP ---

it('does not lock a whole branch (shared IP) because of a few wrong passwords', function (): void {
    RateLimiter::clear('login_ip|127.0.0.1');
    $users = collect(range(1, 4))->map(fn () => User::factory()->create(['password' => 'benar-123456']));

    foreach ($users as $user) {
        foreach (range(1, 3) as $_) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        }
    }

    // 12 kegagalan dari satu IP, tetapi akun lain tetap bisa masuk dengan password benar
    $this->post('/login', ['email' => $users[0]->email, 'password' => 'benar-123456'])->assertRedirect();
    $this->assertAuthenticated();
});

it('locks a single account after repeated failures from different IPs', function (): void {
    $user = User::factory()->create(['password' => 'benar-123456']);

    foreach (range(1, 15) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.'.intdiv($i, 250).'.'.$i])->post('/login', ['email' => $user->email, 'password' => 'salah']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->post('/login', ['email' => $user->email, 'password' => 'benar-123456'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

// --- K5: attempt yang ditinggalkan ditutup dan dinilai otomatis ---

it('closes and grades abandoned attempts past their deadline via the scheduled command', function (): void {
    setUpClassroomFixture();
    $question = makeQuestion($this->course);
    $quiz = makeQuiz($this->class, [$question], ['time_limit_min' => 10]);
    $student = enrStudent();
    enrollIn($this->class, $student);
    $this->actingAs($student)->post("/my/quizzes/{$quiz->id}/start");
    $attempt = QuizAttempt::firstOrFail();
    $this->postJson("/my/attempts/{$attempt->id}/answers", ['question_id' => $question->id, 'option_id' => optionId($question, true), 'seq' => 1])->assertOk();
    auth()->logout();

    $this->artisan('attempts:close-expired')->expectsOutputToContain('0 attempt')->assertSuccessful();
    $this->travel(11)->minutes();
    $this->artisan('attempts:close-expired')->expectsOutputToContain('1 attempt')->assertSuccessful();

    $fresh = $attempt->fresh();
    expect($fresh->status->value)->toBe('graded')->and($fresh->timed_out)->toBeTrue()->and((float) $fresh->score)->toBe(1.0);
    $this->artisan('attempts:close-expired')->expectsOutputToContain('0 attempt'); // idempoten
});

// --- K6: nilai lulus ---

it('applies the passing score boundary', function (): void {
    $passing = new QuizPassing;

    expect($passing->isPassing(7, 10, 70))->toBeTrue()->and($passing->isPassing(6.9, 10, 70))->toBeFalse()
        ->and($passing->isPassing(0, 10, 0))->toBeTrue()->and($passing->isPassing(0, 0, 0))->toBeFalse();
});

// --- K7: masa akses eksplisit + perpanjangan ---

it('sets an explicit access expiry on enrollment and lets a manager extend it with audit', function (): void {
    setUpClassroomFixture();
    $student = enrStudent();
    $this->actingAs($this->adminDps)->post('/admin/enrollments', ['class_id' => $this->class->id, 'user_ids' => [$student->id]]);
    $enrollment = Enrollment::firstOrFail();
    expect($enrollment->access_expires_at->isFuture())->toBeTrue()->and((int) round(now()->diffInMonths($enrollment->access_expires_at)))->toBe(12);

    $enrollment->forceFill(['access_expires_at' => now()->subDay()])->save();
    $this->actingAs($student)->get('/my/courses')->assertInertia(fn ($page) => $page->has('courses', 0));

    $this->actingAs($this->adminDps)->put("/admin/enrollments/{$enrollment->id}/extend", ['months' => 12])->assertSessionHasNoErrors();
    expect($enrollment->fresh()->access_expires_at->isFuture())->toBeTrue()
        ->and(DB::table('activity_logs')->where('description', 'enrollment.access_extended')->count())->toBe(1);
    $this->actingAs($student)->get('/my/courses')->assertInertia(fn ($page) => $page->has('courses', 1));

    $this->actingAs($student)->put("/admin/enrollments/{$enrollment->id}/extend", ['months' => 12])->assertForbidden();
    $this->actingAs(scopeTo(userAs('admin_branch'), $this->org, $this->ubd))->put("/admin/enrollments/{$enrollment->id}/extend", ['months' => 12])->assertNotFound();
});
