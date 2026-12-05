<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Hitungan aktivitas per class untuk ruang kerja dan kotak "perlu tindakan" (query murni, CQS; membaca tabel modul lain
 * langsung agar modul ClassRoom tidak bergantung pada model-modelnya). Pemanggil wajib sudah membatasi `$classIds`
 * ke class yang boleh dikelola penggunanya.
 */
final class ClassActivityCounts
{
    /**
     * @param  list<int>  $classIds
     * @return array<int, array<string, int>>
     */
    public function forClasses(array $classIds): array
    {
        $result = array_fill_keys($classIds, ['participants' => 0, 'assignments' => 0, 'quizzes' => 0, 'to_grade' => 0, 'essays' => 0]);
        if ($classIds === []) {
            return $result;
        }

        $this->fill($result, 'participants', DB::table('enrollments')->whereIn('class_id', $classIds)->whereIn('status', ['active', 'completed'])->whereNull('deleted_at')->groupBy('class_id')->selectRaw('class_id, count(*) as n')->pluck('n', 'class_id'));
        $this->fill($result, 'assignments', DB::table('assignments')->whereIn('class_id', $classIds)->where('is_published', true)->whereNull('deleted_at')->groupBy('class_id')->selectRaw('class_id, count(*) as n')->pluck('n', 'class_id'));
        $this->fill($result, 'quizzes', DB::table('quizzes')->whereIn('class_id', $classIds)->where('is_published', true)->whereNull('deleted_at')->groupBy('class_id')->selectRaw('class_id, count(*) as n')->pluck('n', 'class_id'));

        // Tugas menunggu nilai: hanya versi TERBARU tiap peserta yang belum dinilai.
        $this->fill($result, 'to_grade', DB::table('assignment_submissions as s')
            ->join('assignments as a', 'a.id', '=', 's.assignment_id')
            ->whereIn('a.class_id', $classIds)->whereNull('s.deleted_at')->whereIn('s.status', ['submitted', 'late'])
            ->whereRaw('s.version = (select max(v.version) from assignment_submissions v where v.assignment_id = s.assignment_id and v.user_id = s.user_id and v.deleted_at is null)')
            ->groupBy('a.class_id')->selectRaw('a.class_id as class_id, count(*) as n')->pluck('n', 'class_id'));

        $this->fill($result, 'essays', DB::table('quiz_attempts as t')
            ->join('quizzes as q', 'q.id', '=', 't.quiz_id')
            ->whereIn('q.class_id', $classIds)->where('t.status', 'needs_review')
            ->groupBy('q.class_id')->selectRaw('q.class_id as class_id, count(*) as n')->pluck('n', 'class_id'));

        return $result;
    }

    /**
     * @param  array<int, array<string, int>>  $result
     * @param  Collection<int|string, mixed>  $counts
     */
    private function fill(array &$result, string $key, $counts): void
    {
        foreach ($counts as $classId => $n) {
            $result[(int) $classId][$key] = (int) $n;
        }
    }
}
