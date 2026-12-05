<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Learner\Services\CoursePlayerService;
use App\Modules\Progress\Models\LearningHistory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Progres belajar contoh (hanya lokal): beberapa peserta PHT101 Kelas A Denpasar menyelesaikan sebagian materi. Lewat
 * CoursePlayerService sehingga riwayat belajar ikut tercatat. Idempoten (penyelesaian kedua tidak mengubah apa pun) dan
 * melengkapi riwayat untuk penyelesaian lama yang belum tercatat. Membutuhkan EnrollmentSeeder dan MediterraneanBaliContentSeeder.
 */
class ProgressSeeder extends Seeder
{
    /** @var array<string, int> email => jumlah materi pertama yang diselesaikan */
    private const COMPLETED = ['student@example.com' => 3, 'made.ayu@example.com' => 2, 'putu.gede@example.com' => 1];

    public function run(): void
    {
        if (! app()->environment(['local', 'staging', 'testing'])) {
            return;
        }

        $class = ClassRoom::query()->where('name', 'Kelas A Denpasar')->whereHas('course', fn ($q) => $q->where('code', 'PHT101'))->first();
        if ($class === null) {
            return;
        }

        DB::transaction(function () use ($class): void {
            $player = app(CoursePlayerService::class);
            $materials = $player->visibleItems($class)['materials'];

            foreach (self::COMPLETED as $email => $count) {
                $user = User::query()->where('email', $email)->first();
                if ($user === null) {
                    continue;
                }
                foreach (array_slice($materials, 0, $count) as $materialId) {
                    $player->complete($class, $materialId, $user);
                }
                $this->backfill($class, $user, array_slice($materials, 0, $count));
            }
        });
    }

    /**
     * Penyelesaian materi yang terjadi sebelum riwayat belajar ada ikut dicatat (sekali).
     *
     * @param  list<int>  $materialIds
     */
    private function backfill(ClassRoom $class, User $user, array $materialIds): void
    {
        $done = DB::table('material_completions')->where('user_id', $user->id)->whereIn('material_id', $materialIds)->get(['material_id', 'completed_at']);
        foreach ($done as $row) {
            $exists = LearningHistory::withoutGlobalScopes()->where('user_id', $user->id)->where('class_id', $class->id)->where('event', LearningHistory::MATERIAL_COMPLETED)->where('subject_id', $row->material_id)->exists();
            if (! $exists) {
                $history = (new LearningHistory)->forceFill(['user_id' => $user->id, 'class_id' => $class->id, 'organization_id' => $class->organization_id, 'branch_id' => $class->branch_id, 'event' => LearningHistory::MATERIAL_COMPLETED, 'subject_type' => 'material', 'subject_id' => $row->material_id]);
                $history->created_at = $row->completed_at;
                $history->save();
            }
        }
    }
}
