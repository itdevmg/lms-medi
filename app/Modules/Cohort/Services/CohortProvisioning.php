<?php

declare(strict_types=1);

namespace App\Modules\Cohort\Services;

use App\Models\User;
use App\Modules\Academic\Models\Semester;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Cohort\Models\Cohort;
use App\Modules\Curriculum\Models\CurriculumItem;
use App\Modules\Enrollment\Services\EnrollmentService;
use App\Modules\Enrollment\Services\ParticipantEligibility;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Daftar ulang rombongan: untuk setiap matkul pada paket (program studi + semester) memastikan ada satu class bagi
 * rombongan itu, lalu mendaftarkan seluruh mahasiswa rombongan. Idempoten: dijalankan ulang hanya menambah class/peserta
 * yang belum ada (mis. mahasiswa baru masuk rombongan). Tidak pernah menghapus atau mengeluarkan siapa pun.
 */
final class CohortProvisioning
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly ParticipantEligibility $eligibility,
        private readonly ActivityLogger $audit,
    ) {}

    /**
     * Pratinjau tanpa mengubah apa pun.
     *
     * @return array{members: int, courses: list<array{course: string, class_exists: bool, has_instructor: bool}>}
     */
    public function preview(Cohort $cohort, Semester $semester): array
    {
        $courses = [];
        foreach ($this->items($cohort, $semester) as $item) {
            $class = ClassRoom::query()->where('cohort_id', $cohort->getKey())->where('course_id', $item->course_id)->withCount('instructors')->first();
            $courses[] = ['course' => "{$item->course->code} — {$item->course->title}", 'class_exists' => $class !== null, 'has_instructor' => $class !== null && $class->instructors_count > 0];
        }

        return ['members' => $cohort->memberProfiles()->count(), 'courses' => $courses];
    }

    /** @return array{classes_created: int, enrolled: int, skipped: int, without_instructor: int} */
    public function provision(Cohort $cohort, Semester $semester, User $actor): array
    {
        $result = DB::transaction(function () use ($cohort, $semester, $actor): array {
            $created = 0;
            $enrolled = 0;
            $skipped = 0;
            $withoutInstructor = 0;
            $memberIds = array_values(array_map(fn ($id): int => (int) $id, $cohort->memberProfiles()->pluck('user_id')->all()));

            foreach ($this->items($cohort, $semester) as $item) {
                $class = ClassRoom::query()->where('cohort_id', $cohort->getKey())->where('course_id', $item->course_id)->first();
                if ($class === null) {
                    $class = $this->createClass($cohort, $semester, $item);
                    $created++;
                }

                $eligible = array_values(array_map(fn ($id): int => (int) $id, $this->eligibility->query($class)->whereIn('users.id', $memberIds)->pluck('users.id')->all()));
                if ($eligible !== []) {
                    $outcome = $this->enrollments->enroll($class, $eligible, $actor);
                    $enrolled += $outcome['enrolled'];
                    $skipped += $outcome['skipped'];
                }
                $withoutInstructor += $class->instructors()->exists() ? 0 : 1;
            }

            return ['classes_created' => $created, 'enrolled' => $enrolled, 'skipped' => $skipped, 'without_instructor' => $withoutInstructor];
        });

        $this->audit->log('cohort', 'cohort.provisioned', $cohort, ['semester_id' => $semester->getKey()] + $result, $actor);

        return $result;
    }

    /** @return Collection<int, CurriculumItem> */
    private function items(Cohort $cohort, Semester $semester)
    {
        return CurriculumItem::query()->with('course:id,code,title,organization_id')->where('study_program_id', $cohort->study_program_id)->where('semester_id', $semester->getKey())->orderBy('id')->get();
    }

    /** Dosen ditetapkan kemudian oleh admin cabang (satu dosen/set dosen per matkul per rombongan). */
    private function createClass(Cohort $cohort, Semester $semester, CurriculumItem $item): ClassRoom
    {
        $class = new ClassRoom;
        $class->forceFill([
            'course_id' => $item->course_id, 'name' => $cohort->name, 'semester_id' => $semester->getKey(), 'status' => 'open',
            'organization_id' => $item->course->organization_id, 'branch_id' => $cohort->branch_id, 'cohort_id' => $cohort->getKey(),
        ])->save();

        return $class;
    }
}
