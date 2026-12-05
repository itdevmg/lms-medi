<?php

declare(strict_types=1);

namespace App\Modules\Grading\Services;

use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Grading\Models\Grade;
use App\Modules\Grading\Models\GradeItem;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya penulis nilai: membuat komponen bila belum ada, menyimpan nilai, dan menulis riwayat + audit
 * setiap kali nilai berubah (nilai lama/baru, pelaku, alasan). Pelaku null = penilaian otomatis sistem.
 */
final class GradeRecorder
{
    public function __construct(
        private readonly ActivityLogger $audit,
    ) {}

    public function record(ClassRoom $class, string $sourceType, int $sourceId, string $name, float $maxScore, User $student, float $score, ?string $feedback, ?User $actor, string $reason): Grade
    {
        return DB::transaction(function () use ($class, $sourceType, $sourceId, $name, $maxScore, $student, $score, $feedback, $actor, $reason): Grade {
            $item = $this->item($class, $sourceType, $sourceId, $name, $maxScore);
            $grade = Grade::query()->where('grade_item_id', $item->id)->where('user_id', $student->getKey())->lockForUpdate()->first() ?? new Grade;
            $old = $grade->exists ? (float) $grade->score : null;

            $grade->forceFill(['grade_item_id' => $item->id, 'user_id' => $student->getKey(), 'score' => $score, 'feedback' => $feedback ?? $grade->feedback, 'graded_by' => $actor?->getKey()])->save();

            if ($old === null || abs($old - $score) > 0.004) {
                $grade->histories()->create(['old_score' => $old, 'new_score' => $score, 'changed_by' => $actor?->getKey(), 'reason' => $reason]);
                $this->audit->log('grade', 'grade.updated', $grade, [
                    'old' => ['score' => $old], 'new' => ['score' => $score],
                    'item' => $item->name, 'class_id' => $class->getKey(), 'branch_id' => $class->branch_id, 'user_id' => $student->getKey(), 'reason' => $reason,
                ], $actor);
            }

            return $grade;
        });
    }

    public function item(ClassRoom $class, string $sourceType, int $sourceId, string $name, float $maxScore): GradeItem
    {
        $item = GradeItem::query()->where('class_id', $class->getKey())->where('source_type', $sourceType)->where('source_id', $sourceId)->first();
        if ($item === null) {
            $item = new GradeItem;
            $item->forceFill([
                'class_id' => $class->getKey(), 'organization_id' => $class->organization_id, 'branch_id' => $class->branch_id,
                'source_type' => $sourceType, 'source_id' => $sourceId, 'name' => $name, 'weight' => 0, 'max_score' => $maxScore,
            ])->save();
        }

        return $item;
    }
}
