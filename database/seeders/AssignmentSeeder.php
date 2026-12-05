<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Submission\Models\AssignmentSubmission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Tugas contoh untuk class Mediterranean Bali dan satu pengumpulan contoh. Idempoten (kunci: class + judul;
 * pengumpulan: tugas + peserta + versi) dan tidak menghapus apa pun. Membutuhkan MediterraneanBaliCourseSeeder dan
 * EnrollmentSeeder; bagian yang bergantung pada data yang belum ada dilewati.
 */
class AssignmentSeeder extends Seeder
{
    /** @var list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string, 6: bool, 7: bool}> kode course, class, judul, instruksi, tenggat, kebijakan, kumpul ulang, terbit */
    private const ASSIGNMENTS = [
        ['PHT101', 'Kelas A Denpasar', 'Ringkasan klasifikasi hotel', 'Tulis ringkasan satu halaman tentang jenis dan klasifikasi bintang hotel.', '2026-11-05 23:59:00', 'allow', false, true],
        ['PHT101', 'Kelas A Denpasar', 'Observasi grooming staf (draf)', 'Amati penampilan staf di satu hotel dan buat catatannya.', '2026-12-20 23:59:00', 'reject', false, false],
        ['HSK101', 'Kelas A Denpasar', 'Checklist pembersihan kamar', 'Susun checklist urutan pembersihan kamar tamu, boleh berupa foto tulisan tangan.', '2026-12-10 23:59:00', 'penalty', true, true],
        ['TBG101', 'Kelas A Denpasar', 'Foto praktik potongan dasar', 'Unggah foto hasil potongan julienne dan brunoise.', '2026-12-12 23:59:00', 'allow', true, true],
    ];

    /** Tugas yang ditempatkan di akhir sebuah Week (urutan modul). Lainnya muncul di bagian "Tambahan". */
    private const WEEK = ['Ringkasan klasifikasi hotel' => 1, 'Checklist pembersihan kamar' => 2];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::ASSIGNMENTS as [$courseCode, $className, $title, $description, $dueAt, $policy, $resubmit, $published]) {
                $class = ClassRoom::query()->where('name', $className)->whereHas('course', fn ($q) => $q->where('code', $courseCode))->first();
                if ($class === null) {
                    continue;
                }

                $assignment = Assignment::query()->where('class_id', $class->id)->where('title', $title)->first() ?? new Assignment;
                $assignment->fill([
                    'class_id' => $class->id, 'title' => $title, 'description' => $description, 'due_at' => $dueAt, 'max_score' => 100,
                    'late_policy' => $policy, 'late_penalty_percent' => $policy === 'penalty' ? 10 : null, 'allow_resubmit' => $resubmit,
                    'is_published' => $published, 'organization_id' => $class->organization_id, 'branch_id' => $class->branch_id,
                    'course_module_id' => isset(self::WEEK[$title]) ? CourseModule::query()->where('course_id', $class->course_id)->where('position', self::WEEK[$title])->value('id') : null,
                ])->save();
            }

            $this->sampleSubmission();
        });
    }

    /** Mahasiswa demo mengumpulkan tugas pertama setelah tenggat (status terlambat). */
    private function sampleSubmission(): void
    {
        $student = User::query()->where('email', DemoUserSeeder::ACCOUNTS['student']['email'])->first();
        $assignment = Assignment::query()->where('title', 'Ringkasan klasifikasi hotel')->first();
        if ($student === null || $assignment === null) {
            return;
        }

        $exists = AssignmentSubmission::query()->where('assignment_id', $assignment->id)->where('user_id', $student->id)->where('version', 1)->exists();
        if ($exists) {
            return;
        }

        (new AssignmentSubmission)->forceFill([
            'assignment_id' => $assignment->id, 'user_id' => $student->id, 'organization_id' => $assignment->organization_id, 'branch_id' => $assignment->branch_id,
            'version' => 1, 'status' => 'late', 'submitted_at' => '2026-11-07 10:30:00',
            'body' => 'Hotel dikelompokkan menurut lokasi, ukuran, tujuan tamu, dan klasifikasi bintang (1–5).',
        ])->save();
    }
}
