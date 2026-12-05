<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Grading\Models\GradeItem;
use App\Modules\Grading\Services\GradebookService;
use App\Modules\Grading\Services\GradingService;
use App\Modules\Submission\Enums\SubmissionStatus;
use App\Modules\Submission\Models\AssignmentSubmission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Bobot contoh gradebook PHT101 Kelas A Denpasar, satu penilaian tugas contoh, dan komponen tugas yang diterbitkan.
 * Idempoten: bobot ditetapkan ulang ke nilai yang sama, tugas hanya dinilai bila belum, tidak menghapus apa pun.
 * Membutuhkan AssignmentSeeder dan QuizSeeder; bagian yang bergantung pada data yang belum ada dilewati.
 */
class GradingSeeder extends Seeder
{
    /** Bobot per judul komponen (total 100%). */
    private const WEIGHTS = ['Ringkasan klasifikasi hotel' => 40, 'Kuis klasifikasi dan departemen hotel' => 30, 'Kuis etika pelayanan' => 30];

    public function run(): void
    {
        // Attempt yang dikumpulkan sebelum penilaian otomatis ada ikut dinilai (idempoten: hanya status Submitted).
        QuizAttempt::withoutGlobalScopes()->where('status', 'submitted')->pluck('id')->each(fn (int $id) => app(GradingService::class)->autoGradeAttempt($id));

        $class = ClassRoom::query()->where('name', 'Kelas A Denpasar')->whereHas('course', fn ($q) => $q->where('code', 'PHT101'))->first();
        $teacher = User::query()->where('email', DemoUserSeeder::ACCOUNTS['instructor']['email'])->first();
        if ($class === null || $teacher === null) {
            return;
        }

        DB::transaction(function () use ($class, $teacher): void {
            $book = app(GradebookService::class);
            $book->ensureItems($class);

            $items = GradeItem::query()->where('class_id', $class->id)->get();
            $weights = [];
            foreach ($items as $item) {
                if (isset(self::WEIGHTS[$item->name])) {
                    $weights[$item->id] = self::WEIGHTS[$item->name];
                }
            }
            if (round(array_sum($weights), 2) !== 100.0) {
                return; // komponen belum lengkap (tugas/quiz belum di-seed)
            }
            $book->updateWeights($class, $weights, $teacher);

            $submission = AssignmentSubmission::query()->where('status', SubmissionStatus::Late->value)->whereHas('assignment', fn ($q) => $q->where('title', 'Ringkasan klasifikasi hotel'))->first();
            if ($submission !== null) {
                app(GradingService::class)->gradeSubmission($submission, 85, 'Ringkasan sudah baik; tambahkan contoh klasifikasi bintang.', false, $teacher);
            }

            $assignmentItem = $items->firstWhere('name', 'Ringkasan klasifikasi hotel');
            if ($assignmentItem !== null && ! $assignmentItem->isPublished()) {
                $book->setPublished($assignmentItem, true, $teacher);
            }
        });
    }
}
