<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

use App\Models\User;
use App\Modules\Organization\Enums\Degree;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\StudyProgram;
use App\Modules\Organization\Models\UserScope;

/** Pengguna dengan satu role bawaan (RolePermissionSeeder harus sudah dijalankan). */
function userAs(string $role, array $attrs = []): User
{
    $user = User::factory()->create($attrs);
    $user->assignRole($role);

    return $user;
}

/**
 * Struktur organisasi minimal untuk test: satu organisasi dan satu program studi.
 *
 * @return array{organization: Organization, program: StudyProgram}
 */
function makeStructure(): array
{
    $organization = Organization::create(['code' => 'UNI', 'name' => 'Universitas Contoh']);
    $program = StudyProgram::create(['organization_id' => $organization->id, 'code' => 'TI', 'name' => 'Teknik Informatika', 'degree' => Degree::S1]);

    return compact('organization', 'program');
}

/** Organisasi uji (dibuat sekali per kode). */
function testOrganization(string $code = 'ORG1'): Organization
{
    return Organization::withoutGlobalScopes()->firstOrCreate(['code' => $code], ['name' => "Organisasi {$code}"]);
}

/** Cabang uji milik sebuah organisasi (dibuat sekali per kode). */
function testBranch(?Organization $organization = null, string $code = 'B1'): Branch
{
    $organization ??= testOrganization();

    return Branch::withoutGlobalScopes()->firstOrCreate(['organization_id' => $organization->id, 'code' => $code], ['name' => "Cabang {$code}"]);
}

/** Memberi pengguna cakupan data (cabang null = seluruh cabang pada organisasi). */
function scopeTo(User $user, ?Organization $organization = null, ?Branch $branch = null): User
{
    UserScope::create(['user_id' => $user->id, 'organization_id' => ($organization ?? testOrganization())->id, 'branch_id' => $branch?->id]);

    return $user;
}

/*
|--------------------------------------------------------------------------
| Fixture kelas & peserta (M5+): satu organisasi dengan dua cabang, admin cabang, pengampu, dan class Academic.
|--------------------------------------------------------------------------
| Dipakai test Enrollment, Assignment/Submission, dan Quiz. Membutuhkan RolePermissionSeeder lebih dulu.
*/

use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Models\Course;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Question\Models\Question;
use App\Modules\Quiz\Models\Quiz;

function setUpClassroomFixture(): void
{
    $structure = makeStructure();
    test()->program = $structure['program'];
    test()->org = testOrganization();
    test()->dps = testBranch(test()->org, 'DPS');
    test()->ubd = testBranch(test()->org, 'UBD');

    test()->admin = userAs('super_admin');
    test()->adminDps = scopeTo(userAs('admin_branch'), test()->org, test()->dps);
    test()->teacher = scopeTo(userAs('instructor'), test()->org, test()->dps);

    $year = AcademicYear::create(['name' => '2026/2027', 'start_date' => '2026-08-01', 'end_date' => '2027-07-31']);
    test()->semester = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'start_date' => '2026-08-01', 'end_date' => '2027-01-31']);

    test()->course = enrCourse('HSK101', CourseContext::Academic);
    test()->class = enrClass(test()->course, 'Kelas A', test()->dps, [test()->teacher]);
}

function enrCourse(string $code, CourseContext $context): Course
{
    $course = Course::create(['code' => $code, 'title' => "Course {$code}", 'context' => $context, 'organization_id' => testOrganization()->id, 'is_template' => $context === CourseContext::Academic]);
    $course->forceFill(['status' => CourseStatus::Published])->save();

    return $course;
}

function enrClass(Course $course, string $name, $branch, array $teachers, ?int $capacity = null): ClassRoom
{
    $class = ClassRoom::create(['course_id' => $course->id, 'name' => $name, 'semester_id' => $course->context === CourseContext::Academic ? test()->semester->id : null, 'capacity' => $capacity, 'organization_id' => $course->organization_id, 'branch_id' => $branch?->id]);
    $class->forceFill(['status' => 'open'])->save();
    $class->instructors()->sync(array_map(fn ($u) => $u->id, $teachers));

    return $class;
}

function enrStudent($branch = null, string $role = 'student'): User
{
    $user = userAs($role);
    $branch ??= test()->dps;
    StudentProfile::create(['user_id' => $user->id, 'nim' => 'N'.$user->id, 'study_program_id' => test()->program->id, 'cohort_year' => 2026, 'organization_id' => test()->org->id, 'branch_id' => $branch->id]);

    return $user;
}

/** Course dengan satu modul/lesson/materi terbit, ditambah materi lokal untuk satu class. */
function enrContent(Course $course, ?ClassRoom $localFor = null): array
{
    $module = (new CourseModule(['title' => 'Modul']))->forceFill(['course_id' => $course->id, 'position' => 1, 'is_published' => true]);
    $module->save();
    $lesson = (new Lesson(['title' => 'Lesson']))->forceFill(['course_module_id' => $module->id, 'position' => 1, 'is_published' => true]);
    $lesson->save();
    $make = fn (string $title, ?int $classId): LearningMaterial => tap((new LearningMaterial(['type' => MaterialType::RichText, 'title' => $title, 'body' => '<p>isi</p>']))
        ->forceFill(['lesson_id' => $lesson->id, 'position' => $classId === null ? 1 : 2, 'is_published' => true, 'class_id' => $classId]))->save();
    $core = new LearningMaterial(['type' => MaterialType::RichText, 'title' => 'Inti', 'body' => '<p>isi</p>']);
    $core->forceFill(['lesson_id' => $lesson->id, 'position' => 1, 'is_published' => true])->save();
    $local = null;
    if ($localFor !== null) {
        $local = new LearningMaterial(['type' => MaterialType::RichText, 'title' => 'Lokal', 'body' => '<p>lokal</p>']);
        $local->forceFill(['lesson_id' => $lesson->id, 'position' => 2, 'is_published' => true, 'class_id' => $localFor->id])->save();
    }

    return compact('module', 'lesson', 'core', 'local');
}

/** Mendaftarkan peserta langsung dengan status tertentu (tanpa melewati service, untuk menyiapkan data uji). */
function enrollIn(ClassRoom $class, User $user, string $status = 'active'): Enrollment
{
    $enrollment = new Enrollment;
    $enrollment->forceFill(['user_id' => $user->id, 'class_id' => $class->id, 'organization_id' => $class->organization_id, 'branch_id' => $class->branch_id, 'status' => $status, 'enrolled_at' => now()])->save();

    return $enrollment;
}

/** Soal bank untuk test. $options: daftar [teks, benar?]. Tipe Benar/Salah memakai dua opsi tetap. */
function makeQuestion(Course $course, string $type = 'multiple_choice', string $body = 'Soal?', array $options = [], int $points = 1, ?User $creator = null): Question
{
    $question = new Question;
    $question->forceFill(['course_id' => $course->id, 'organization_id' => $course->organization_id, 'branch_id' => $course->branch_id, 'type' => $type, 'body' => $body, 'points' => $points, 'created_by' => $creator?->id])->save();

    if ($type === 'multiple_choice' && $options === []) {
        $options = [['A', true], ['B', false], ['C', false]];
    }
    if ($type === 'true_false') {
        $options = [['Benar', true], ['Salah', false]];
    }
    foreach (array_values($options) as $i => [$text, $correct]) {
        $question->options()->create(['body' => $text, 'is_correct' => $correct, 'position' => $i + 1]);
    }

    return $question;
}

/** Quiz terbit untuk test. $questions: daftar Question yang dipasang. */
function makeQuiz(ClassRoom $class, array $questions, array $over = []): Quiz
{
    $quiz = new Quiz;
    $quiz->forceFill(array_merge([
        'class_id' => $class->id, 'organization_id' => $class->organization_id, 'branch_id' => $class->branch_id, 'title' => 'Kuis',
        'max_attempts' => 1, 'passing_score' => 70, 'shuffle_questions' => true, 'shuffle_options' => true, 'is_published' => true,
    ], $over))->save();
    foreach (array_values($questions) as $i => $question) {
        $quiz->questions()->attach($question->id, ['position' => $i + 1]);
    }

    return $quiz;
}

/** Tugas terbit untuk test (class fixture). */
function makeAssignment(array $over = []): Assignment
{
    $assignment = new Assignment;
    $assignment->forceFill(array_merge([
        'class_id' => test()->class->id, 'organization_id' => test()->org->id, 'branch_id' => test()->dps->id, 'title' => 'Tugas', 'due_at' => now()->addDay(),
        'max_score' => 100, 'late_policy' => 'allow', 'allow_resubmit' => false, 'is_published' => true,
    ], $over))->save();

    return $assignment;
}

/** Peserta mengerjakan quiz: $picks = [question => option index|teks]; lalu kumpulkan. */
function takeQuiz(Quiz $quiz, array $answers, $student = null): QuizAttempt
{
    $student ??= test()->student;
    test()->actingAs($student)->post("/my/quizzes/{$quiz->id}/start");
    $attempt = QuizAttempt::where('user_id', $student->id)->latest('id')->firstOrFail();
    $seq = 0;
    foreach ($answers as $questionId => $value) {
        $payload = is_int($value) ? ['option_id' => $value] : ['text' => $value];
        test()->postJson("/my/attempts/{$attempt->id}/answers", ['question_id' => $questionId, 'seq' => ++$seq] + $payload)->assertOk();
    }
    test()->post("/my/attempts/{$attempt->id}/submit");

    return $attempt->fresh();
}

function optionId(Question $q, bool $correct): int
{
    return $q->options()->where('is_correct', $correct)->firstOrFail()->id;
}
