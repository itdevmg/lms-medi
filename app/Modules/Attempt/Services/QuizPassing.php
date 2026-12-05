<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Aturan "lulus quiz" (satu tempat): ada attempt berstatus dinilai dengan persentase skor ≥ `passing_score` quiz.
 * Attempt yang masih menunggu penilaian esai belum dihitung lulus. Query murni (CQS).
 */
final class QuizPassing
{
    /**
     * Quiz yang sudah lulus oleh peserta ini.
     *
     * @param  list<int>  $quizIds
     * @return array<int, true> quiz_id => true
     */
    public function passedQuizIds(int $userId, array $quizIds): array
    {
        $ids = $this->base($quizIds)->where('a.user_id', $userId)->distinct()->pluck('a.quiz_id');

        return array_fill_keys(array_map(fn ($id): int => (int) $id, $ids->all()), true);
    }

    /**
     * Jumlah quiz yang lulus per peserta.
     *
     * @param  list<int>  $userIds
     * @param  list<int>  $quizIds
     * @return array<int, int> user_id => jumlah
     */
    public function passedCountByUser(array $userIds, array $quizIds): array
    {
        $rows = $this->base($quizIds)->whereIn('a.user_id', $userIds)->groupBy('a.user_id')->selectRaw('a.user_id as user_id, count(distinct a.quiz_id) as n')->get();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row->user_id] = (int) $row->n;
        }

        return $result;
    }

    /** Apakah skor attempt memenuhi nilai lulus quiz-nya. */
    public function isPassing(float $score, float $max, int $passingScore): bool
    {
        return $max > 0 && $score * 100 >= $passingScore * $max;
    }

    /** @param  list<int>  $quizIds */
    private function base(array $quizIds): Builder
    {
        return DB::table('quiz_attempts as a')
            ->join('quizzes as q', 'q.id', '=', 'a.quiz_id')
            ->whereIn('a.quiz_id', $quizIds)
            ->where('a.status', 'graded')
            ->where('a.max_score', '>', 0)
            ->whereRaw('a.score * 100 >= q.passing_score * a.max_score');
    }
}
