<?php

declare(strict_types=1);

namespace App\Modules\Grading\Services;

use App\Models\User;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Grading\Models\Grade;
use App\Modules\Grading\Models\GradeItem;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gradebook per class: komponen berbobot (dari tugas/quiz terbit), terbit per komponen, dan nilai akhir
 * (FinalScoreCalculator). Peserta hanya melihat komponen yang sudah diterbitkan.
 */
final class GradebookService
{
    public function __construct(
        private readonly GradeRecorder $recorder,
        private readonly FinalScoreCalculator $calculator,
        private readonly ActivityLogger $audit,
    ) {}

    /** Membuat komponen (bobot 0) untuk tugas/quiz terbit yang belum punya. Idempoten. */
    public function ensureItems(ClassRoom $class): void
    {
        foreach (Assignment::query()->where('class_id', $class->getKey())->where('is_published', true)->get() as $assignment) {
            $this->recorder->item($class, GradeItem::SOURCE_ASSIGNMENT, $assignment->getKey(), $assignment->title, (float) $assignment->max_score);
        }
        foreach (Quiz::query()->where('class_id', $class->getKey())->where('is_published', true)->get() as $quiz) {
            $this->recorder->item($class, GradeItem::SOURCE_QUIZ, $quiz->getKey(), $quiz->title, 100);
        }
    }

    /**
     * Tampilan pengajar: komponen, peserta aktif/selesai, nilai per komponen, dan nilai akhir (komponen kosong = 0).
     *
     * @return array<string, mixed>
     */
    public function show(ClassRoom $class): array
    {
        $items = GradeItem::query()->where('class_id', $class->getKey())->orderBy('id')->get();
        $grades = Grade::query()->whereIn('grade_item_id', $items->pluck('id'))->get()->groupBy('user_id');
        $enrollments = Enrollment::query()->where('class_id', $class->getKey())->whereIn('status', ['active', 'completed'])->with('user:id,name,email')->get()->sortBy('user.name');

        $rows = $enrollments->map(function (Enrollment $e) use ($items, $grades): array {
            $mine = ($grades->get($e->user_id) ?? collect())->keyBy('grade_item_id');
            $scores = [];
            $components = [];
            foreach ($items as $item) {
                $score = $mine->get($item->id)?->score;
                $scores[$item->id] = $score === null ? null : (float) $score;
                $components[] = ['weight' => (float) $item->weight, 'score' => $scores[$item->id], 'max' => (float) $item->max_score];
            }

            return ['user_id' => $e->user_id, 'name' => $e->user->name, 'email' => $e->user->email, 'scores' => $scores, 'final' => $this->calculator->calculate($components)];
        })->values()->all();

        return [
            'items' => $items->map(fn (GradeItem $i): array => [
                'id' => $i->id, 'name' => $i->name, 'source_type' => $i->source_type, 'weight' => (float) $i->weight, 'max_score' => (float) $i->max_score, 'published' => $i->isPublished(),
            ])->all(),
            'total_weight' => (float) $items->sum('weight'),
            'rows' => $rows,
        ];
    }

    /**
     * Mengatur bobot komponen (persen). Total tidak boleh melebihi 100.
     *
     * @param  array<int, float|int|string>  $weights  item_id => bobot
     */
    public function updateWeights(ClassRoom $class, array $weights, User $actor): void
    {
        $items = GradeItem::query()->where('class_id', $class->getKey())->get()->keyBy('id');
        throw_if(array_diff_key($weights, $items->all()) !== [], ValidationException::withMessages(['weights' => 'Komponen bukan bagian dari class ini.']));

        $final = [];
        foreach ($items as $id => $item) {
            $final[$id] = isset($weights[$id]) ? round((float) $weights[$id], 2) : (float) $item->weight;
            throw_if($final[$id] < 0 || $final[$id] > 100, ValidationException::withMessages(['weights' => 'Bobot harus 0–100.']));
        }
        throw_if(round(array_sum($final), 2) > 100, ValidationException::withMessages(['weights' => 'Total bobot tidak boleh melebihi 100%.']));

        DB::transaction(function () use ($items, $final, $class, $actor): void {
            foreach ($items as $id => $item) {
                $item->forceFill(['weight' => $final[$id]])->save();
            }
            $this->audit->log('grade', 'gradebook.weights_updated', $class, ['new' => $final], $actor);
        });
    }

    /** Menerbitkan/menarik komponen. Penerbitan mensyaratkan total bobot class tepat 100%. */
    public function setPublished(GradeItem $item, bool $published, User $actor): void
    {
        if ($published) {
            $total = (float) GradeItem::query()->where('class_id', $item->class_id)->sum('weight');
            throw_if(abs($total - 100) > 0.004, ValidationException::withMessages(['published' => 'Total bobot komponen harus 100% sebelum nilai diterbitkan.']));
        }

        $item->forceFill(['published_at' => $published ? now() : null])->save();
        $this->audit->log('grade', $published ? 'gradebook.item_published' : 'gradebook.item_unpublished', $item, ['name' => $item->name], $actor);
    }

    /**
     * Tampilan peserta: hanya komponen terbit; nilai akhir sementara dinormalkan ke komponen terbit.
     *
     * @return array{items: list<array<string, mixed>>, final: float|null}
     */
    public function forStudent(ClassRoom $class, User $student): array
    {
        $items = GradeItem::query()->where('class_id', $class->getKey())->whereNotNull('published_at')->orderBy('id')->get();
        $grades = Grade::query()->whereIn('grade_item_id', $items->pluck('id'))->where('user_id', $student->getKey())->get()->keyBy('grade_item_id');

        $rows = [];
        $components = [];
        foreach ($items as $item) {
            $grade = $grades->get($item->id);
            $rows[] = ['name' => $item->name, 'weight' => (float) $item->weight, 'max_score' => (float) $item->max_score, 'score' => $grade === null ? null : (float) $grade->score, 'feedback' => $grade?->feedback];
            $components[] = ['weight' => (float) $item->weight, 'score' => $grade === null ? null : (float) $grade->score, 'max' => (float) $item->max_score];
        }

        return ['items' => $rows, 'final' => $this->calculator->calculate($components, normalize: true)];
    }

    /**
     * Ringkasan nilai di seluruh class peserta (halaman My Grades).
     *
     * @return array<int, array<string, mixed>>
     */
    public function myGrades(User $student): array
    {
        $classes = ClassRoom::query()->with('course:id,code,title')
            ->whereIn('id', Enrollment::query()->where('user_id', $student->getKey())->withinAccessWindow()->whereIn('status', ['active', 'completed'])->select('class_id'))->get();

        return $classes->map(fn (ClassRoom $c): array => ['class_id' => $c->id, 'course_title' => $c->course->title, 'class_name' => $c->name] + $this->forStudent($c, $student))->all();
    }

    /** Apakah komponen sumber ini sudah diterbitkan (menentukan boleh/tidaknya peserta melihat nilai & umpan balik). */
    public function isPublished(string $sourceType, int $sourceId): bool
    {
        return GradeItem::query()->where('source_type', $sourceType)->where('source_id', $sourceId)->whereNotNull('published_at')->exists();
    }
}
