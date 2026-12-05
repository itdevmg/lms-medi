<?php

declare(strict_types=1);

namespace App\Modules\Submission\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Aturan "tugas selesai" (satu tempat): peserta punya pengumpulan dan versi TERBARU-nya tidak dikembalikan untuk revisi.
 * Query murni (CQS).
 */
final class SubmissionDone
{
    /**
     * @param  list<int>  $assignmentIds
     * @return array<int, true> assignment_id => true
     */
    public function doneAssignmentIds(int $userId, array $assignmentIds): array
    {
        $ids = $this->base($assignmentIds)->where('s.user_id', $userId)->pluck('s.assignment_id');

        return array_fill_keys(array_map(fn ($id): int => (int) $id, $ids->all()), true);
    }

    /**
     * @param  list<int>  $userIds
     * @param  list<int>  $assignmentIds
     * @return array<int, int> user_id => jumlah tugas selesai
     */
    public function doneCountByUser(array $userIds, array $assignmentIds): array
    {
        $rows = $this->base($assignmentIds)->whereIn('s.user_id', $userIds)->groupBy('s.user_id')->selectRaw('s.user_id as user_id, count(distinct s.assignment_id) as n')->get();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row->user_id] = (int) $row->n;
        }

        return $result;
    }

    /** @param  list<int>  $assignmentIds */
    private function base(array $assignmentIds): Builder
    {
        return DB::table('assignment_submissions as s')
            ->whereIn('s.assignment_id', $assignmentIds)
            ->whereNull('s.deleted_at')
            ->where('s.status', '!=', 'returned_for_revision')
            ->whereRaw('s.version = (select max(v.version) from assignment_submissions v where v.assignment_id = s.assignment_id and v.user_id = s.user_id and v.deleted_at is null)');
    }
}
