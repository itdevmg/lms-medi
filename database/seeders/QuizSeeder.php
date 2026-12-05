<?php

namespace Database\Seeders;

use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Models\Course;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Question\Models\Question;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Bank soal dan quiz contoh untuk course Mediterranean Bali. Idempoten (soal: course + isi pertanyaan; quiz: class +
 * judul; opsi hanya dibuat saat soal baru karena soal di quiz dikunci) dan tidak menghapus apa pun. Membutuhkan
 * MediterraneanBaliCourseSeeder; bagian yang bergantung pada data yang belum ada dilewati.
 */
class QuizSeeder extends Seeder
{
    /**
     * Kode course => daftar [tipe, pertanyaan, poin, opsi/jawaban: daftar [teks, benar?]].
     *
     * @var array<string, list<array{0: string, 1: string, 2: int, 3: list<array{0: string, 1: bool}>}>>
     */
    private const QUESTIONS = [
        'PHT101' => [
            ['multiple_choice', 'Hotel dengan klasifikasi tertinggi memiliki berapa bintang?', 1, [['3', false], ['4', false], ['5', true], ['6', false]]],
            ['multiple_choice', 'Departemen yang menangani reservasi, check-in, dan check-out disebut?', 1, [['Front Office', true], ['Housekeeping', false], ['Kitchen', false]]],
            ['multiple_choice', 'Manakah yang termasuk food and beverage division?', 1, [['Kitchen dan Restaurant', true], ['Laundry', false], ['Security', false]]],
            ['true_false', 'Penampilan rapi dan nametag terpasang adalah standar dasar grooming staf hotel.', 1, [['Benar', true], ['Salah', false]]],
            ['true_false', 'Staf hotel tidak perlu menyapa tamu bila sedang sibuk.', 1, [['Benar', false], ['Salah', true]]],
            ['multiple_choice', 'Resort umumnya berlokasi di?', 1, [['Kawasan wisata/pantai', true], ['Kawasan industri', false], ['Bandara', false]]],
            ['short_answer', 'Sebutkan singkatan FO untuk departemen meja depan hotel.', 2, [['front office', true], ['fo', true]]],
            ['essay', 'Jelaskan pentingnya etika pelayanan bagi reputasi hotel.', 5, []],
            ['multiple_choice', 'Sikap yang tepat saat menyapa tamu adalah?', 1, [['Tersenyum, kontak mata, dan salam', true], ['Menyapa tanpa menoleh', false], ['Menunggu tamu menyapa lebih dulu', false]]],
            ['multiple_choice', 'Metode LEARN dipakai untuk?', 1, [['Menangani keluhan tamu', true], ['Menghitung tarif kamar', false], ['Menyusun jadwal kerja', false]]],
            ['true_false', 'Grooming mencakup seragam bersih dan nametag terpasang.', 1, [['Benar', true], ['Salah', false]]],
            ['short_answer', 'Sebut satu langkah dalam metode LEARN.', 2, [['listen', true], ['empathize', true], ['apologize', true], ['resolve', true], ['notify', true]]],
        ],
        'HSK101' => [
            ['multiple_choice', 'Apa yang dilakukan pertama kali sebelum masuk kamar tamu?', 1, [['Mengetuk dan menyebut "Housekeeping"', true], ['Langsung membuka pintu', false], ['Mematikan lampu', false]]],
            ['true_false', 'Bahan kimia pembersih harus dibaca labelnya sebelum dipakai.', 1, [['Benar', true], ['Salah', false]]],
            ['short_answer', 'Sebut satu perlengkapan wajib pada trolley housekeeping.', 1, [['linen', true], ['amenities', true], ['bahan pembersih', true]]],
            ['essay', 'Uraikan urutan pembersihan kamar tamu.', 5, []],
        ],
    ];

    /**
     * Kode course, class, judul, pengaturan. `module` = urutan week penutup; `range` = [dari, sampai] indeks soal bank.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: array<string, mixed>}>
     */
    private const QUIZZES = [
        ['PHT101', 'Kelas A Denpasar', 'Kuis klasifikasi dan departemen hotel', ['module' => 1, 'range' => [0, 7], 'time_limit_min' => 15, 'max_attempts' => 2, 'passing_score' => 70, 'questions_per_attempt' => 5, 'available_from' => '2026-11-01 00:00:00', 'available_until' => '2027-01-31 23:59:00']],
        ['PHT101', 'Kelas A Denpasar', 'Kuis etika pelayanan', ['module' => 2, 'range' => [8, 11], 'time_limit_min' => 10, 'max_attempts' => 2, 'passing_score' => 70, 'questions_per_attempt' => null, 'available_from' => null, 'available_until' => null]],
        ['HSK101', 'Kelas A Denpasar', 'Kuis dasar housekeeping', ['module' => 1, 'range' => [0, 3], 'time_limit_min' => null, 'max_attempts' => 3, 'passing_score' => 60, 'questions_per_attempt' => null, 'available_from' => null, 'available_until' => null]],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::QUESTIONS as $courseCode => $items) {
                $course = Course::query()->where('code', $courseCode)->first();
                if ($course !== null) {
                    $this->questions($course, $items);
                }
            }

            foreach (self::QUIZZES as [$courseCode, $className, $title, $settings]) {
                $this->quiz($courseCode, $className, $title, $settings);
            }
        });
    }

    /** @param  list<array{0: string, 1: string, 2: int, 3: list<array{0: string, 1: bool}>}>  $items */
    private function questions(Course $course, array $items): void
    {
        foreach ($items as [$type, $body, $points, $options]) {
            if (Question::query()->where('course_id', $course->id)->where('body', $body)->exists()) {
                continue;
            }

            $question = new Question;
            $question->forceFill(['course_id' => $course->id, 'organization_id' => $course->organization_id, 'branch_id' => $course->branch_id, 'type' => $type, 'body' => $body, 'points' => $points])->save();
            foreach ($options as $index => [$text, $correct]) {
                $question->options()->create(['body' => $text, 'is_correct' => $correct, 'position' => $index + 1]);
            }
        }
    }

    /** @param  array<string, mixed>  $settings */
    private function quiz(string $courseCode, string $className, string $title, array $settings): void
    {
        $class = ClassRoom::query()->where('name', $className)->whereHas('course', fn ($q) => $q->where('code', $courseCode))->first();
        if ($class === null) {
            return;
        }

        $module = CourseModule::query()->where('course_id', $class->course_id)->where('position', $settings['module'])->first();
        [$from, $to] = $settings['range'];
        unset($settings['module'], $settings['range']);

        $quiz = Quiz::query()->where('class_id', $class->id)->where('title', $title)->first() ?? new Quiz;
        $quiz->fill($settings + [
            'course_module_id' => $module?->id,
            'class_id' => $class->id, 'title' => $title, 'organization_id' => $class->organization_id, 'branch_id' => $class->branch_id,
            'shuffle_questions' => true, 'shuffle_options' => true, 'is_published' => true,
        ])->save();

        $ids = Question::query()->where('course_id', $class->course_id)->orderBy('id')->offset($from)->limit($to - $from + 1)->pluck('id');
        $position = 0;
        foreach ($ids as $id) {
            $quiz->questions()->syncWithoutDetaching([$id => ['position' => ++$position]]);
        }
    }
}
