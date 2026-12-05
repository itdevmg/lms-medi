<?php

declare(strict_types=1);

use App\Modules\Assignment\Models\Assignment;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Cohort\Models\Cohort;
use App\Modules\Course\Models\Course;
use App\Modules\Curriculum\Models\CurriculumItem;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Grading\Models\Grade;
use App\Modules\Grading\Models\GradeHistory;
use App\Modules\Grading\Models\GradeItem;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\InstructorProfile;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\StudentProfile;
use App\Modules\Organization\Models\StudyProgram;
use App\Modules\Progress\Models\LearningHistory;
use App\Modules\Question\Models\Question;
use App\Modules\Question\Models\QuestionOption;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Submission\Models\AssignmentSubmission;
use Database\Seeders\AcademicPeriodSeeder;
use Database\Seeders\AssignmentSeeder;
use Database\Seeders\ClassSeeder;
use Database\Seeders\CohortSeeder;
use Database\Seeders\CourseSeeder;
use Database\Seeders\DemoProfileSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\EnrollmentSeeder;
use Database\Seeders\GradingSeeder;
use Database\Seeders\LearningContentSeeder;
use Database\Seeders\MediterraneanBaliContentSeeder;
use Database\Seeders\MediterraneanBaliCourseSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\ProgressSeeder;
use Database\Seeders\QuizSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('seeds sample courses and classes idempotently', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, AcademicPeriodSeeder::class, CourseSeeder::class, ClassSeeder::class]);
    $this->seed([CourseSeeder::class, ClassSeeder::class]);

    expect(Course::count())->toBe(1)
        ->and(ClassRoom::count())->toBe(1) // tanpa OrganizationSeeder tidak ada cabang: kelas cabang Ubud dilewati
        ->and(ClassRoom::first()->instructors()->count())->toBe(1);
});

it('skips classes when the demo instructor does not exist', function (): void {
    $this->seed(CourseSeeder::class);
    $this->seed(ClassSeeder::class);

    expect(ClassRoom::count())->toBe(0);
});

it('seeds demo profiles idempotently, tied to the demo accounts', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, OrganizationSeeder::class, DemoProfileSeeder::class]);
    $this->seed(DemoProfileSeeder::class);

    expect(StudentProfile::count())->toBe(1)
        ->and(InstructorProfile::count())->toBe(2) // dua dosen demo (Denpasar dan Ubud)
        ->and(StudentProfile::first()->user->email)->toBe('student@example.com');
});

it('seeds learning content idempotently, including an unpublished module', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed([CourseSeeder::class, LearningContentSeeder::class]);
    $this->seed(LearningContentSeeder::class);

    expect(CourseModule::count())->toBe(2)
        ->and(Lesson::count())->toBe(3)
        ->and(LearningMaterial::count())->toBe(5)
        ->and(CourseModule::where('is_published', false)->count())->toBe(1);
});

it('seeds a central template with classes in two branches and local material per class', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, OrganizationSeeder::class, DemoProfileSeeder::class, AcademicPeriodSeeder::class, CourseSeeder::class, ClassSeeder::class, LearningContentSeeder::class]);
    $this->seed([ClassSeeder::class, LearningContentSeeder::class]);

    $template = Course::where('code', 'IF101')->firstOrFail();

    expect($template->is_template)->toBeTrue()
        ->and(ClassRoom::where('course_id', $template->id)->distinct()->count('branch_id'))->toBe(2)
        ->and(LearningMaterial::whereNotNull('class_id')->count())->toBe(2)
        ->and(LearningMaterial::count())->toBe(7);
});

it('seeds only the campus organization (Mediterranean Bali) with its 5 branches and hospitality programs', function (): void {
    $this->seed(OrganizationSeeder::class);

    $campus = Organization::where('code', 'UNI')->firstOrFail();

    expect(Organization::count())->toBe(1)->and($campus->name)->toBe('Mediterranean Bali')
        ->and(Branch::where('organization_id', $campus->id)->count())->toBe(5)
        ->and(StudyProgram::whereIn('code', ['PHT', 'TBG', 'SPA'])->count())->toBe(3);
});

it('seeds the Mediterranean Bali curriculum idempotently with classes and content', function (): void {
    Storage::fake('local');
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, OrganizationSeeder::class, AcademicPeriodSeeder::class, MediterraneanBaliCourseSeeder::class, MediterraneanBaliContentSeeder::class]);
    $this->seed([MediterraneanBaliCourseSeeder::class, MediterraneanBaliContentSeeder::class]);

    $campusId = Organization::where('code', 'UNI')->value('id');

    expect(Course::where('organization_id', $campusId)->where('is_template', true)->count())->toBe(12)
        ->and(Course::where('code', 'SPA102')->firstOrFail()->category->name)->toBe('Spa dan Kebugaran')
        ->and(ClassRoom::count())->toBe(10)
        ->and(ClassRoom::whereHas('course', fn ($q) => $q->where('code', 'HSK101'))->distinct()->count('branch_id'))->toBe(2)
        ->and(CourseModule::count())->toBe(12)
        ->and(LearningMaterial::count())->toBe(26);
});

it('seeds demo students and their class enrollments idempotently', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, OrganizationSeeder::class, DemoProfileSeeder::class, AcademicPeriodSeeder::class, CourseSeeder::class, ClassSeeder::class, MediterraneanBaliCourseSeeder::class, EnrollmentSeeder::class]);
    $this->seed(EnrollmentSeeder::class);

    expect(StudentProfile::count())->toBe(7)
        ->and(Enrollment::count())->toBe(10)
        ->and(Enrollment::where('status', 'active')->count())->toBe(10);
});

it('seeds sample assignments and one late submission idempotently', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, OrganizationSeeder::class, DemoProfileSeeder::class, AcademicPeriodSeeder::class, CourseSeeder::class, ClassSeeder::class, MediterraneanBaliCourseSeeder::class, EnrollmentSeeder::class, AssignmentSeeder::class]);
    $this->seed(AssignmentSeeder::class);

    expect(Assignment::count())->toBe(4)
        ->and(Assignment::where('is_published', false)->count())->toBe(1)
        ->and(AssignmentSubmission::count())->toBe(1)
        ->and(AssignmentSubmission::first()->status->value)->toBe('late');
});

it('seeds the question bank and quizzes idempotently', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, OrganizationSeeder::class, DemoProfileSeeder::class, AcademicPeriodSeeder::class, CourseSeeder::class, ClassSeeder::class, MediterraneanBaliCourseSeeder::class, QuizSeeder::class]);
    $this->seed(QuizSeeder::class);

    expect(Question::count())->toBe(16)
        ->and(QuestionOption::count())->toBe(40)
        ->and(Quiz::count())->toBe(3)
        ->and(Quiz::where('title', 'like', 'Kuis klasifikasi%')->first()->questions()->count())->toBe(8)
        ->and(Quiz::where('title', 'like', 'Kuis klasifikasi%')->first()->questions_per_attempt)->toBe(5);
});

it('seeds gradebook weights, one graded submission and a published component idempotently', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, OrganizationSeeder::class, DemoProfileSeeder::class, AcademicPeriodSeeder::class, CourseSeeder::class, ClassSeeder::class, MediterraneanBaliCourseSeeder::class, EnrollmentSeeder::class, AssignmentSeeder::class, QuizSeeder::class, GradingSeeder::class]);
    $this->seed(GradingSeeder::class);

    expect(GradeItem::count())->toBe(3)
        ->and((float) GradeItem::sum('weight'))->toBe(100.0)
        ->and(GradeItem::whereNotNull('published_at')->count())->toBe(1)
        ->and(Grade::count())->toBe(1)
        ->and(GradeHistory::count())->toBe(1);
});

it('seeds demo progress with learning history idempotently', function (): void {
    Storage::fake('local');
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, OrganizationSeeder::class, DemoProfileSeeder::class, AcademicPeriodSeeder::class, CourseSeeder::class, ClassSeeder::class, MediterraneanBaliCourseSeeder::class, MediterraneanBaliContentSeeder::class, EnrollmentSeeder::class, ProgressSeeder::class]);
    $this->seed(ProgressSeeder::class);

    expect(DB::table('material_completions')->count())->toBe(6)
        ->and(LearningHistory::withoutGlobalScopes()->where('event', 'material_completed')->count())->toBe(6);
});

it('seeds the Perhotelan 2026 cohort, its course package and enrolls its students idempotently', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed([DemoUserSeeder::class, OrganizationSeeder::class, DemoProfileSeeder::class, AcademicPeriodSeeder::class, CourseSeeder::class, ClassSeeder::class, MediterraneanBaliCourseSeeder::class, EnrollmentSeeder::class, CohortSeeder::class]);
    $this->seed(CohortSeeder::class);

    expect(Cohort::count())->toBe(1)->and(CurriculumItem::count())->toBe(4)
        ->and(ClassRoom::where('cohort_id', Cohort::first()->id)->count())->toBe(4)
        ->and(Enrollment::whereHas('classRoom', fn ($q) => $q->whereNotNull('cohort_id'))->whereIn('user_id', Cohort::first()->memberProfiles()->pluck('user_id'))->where('status', 'active')->count())->toBe(8); // 2 anggota × 4 matkul
});
