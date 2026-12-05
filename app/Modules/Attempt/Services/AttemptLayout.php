<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Services;

use App\Modules\Question\Enums\QuestionType;
use App\Modules\Question\Models\QuestionOption;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun soal untuk satu attempt: memilih dari bank (bank boleh lebih besar dari jumlah tampil), mengacak urutan soal
 * dan opsi sesuai pengaturan quiz. Hasilnya disimpan per attempt sehingga tidak berubah saat dimuat ulang.
 */
final class AttemptLayout
{
    /**
     * @return array{questions: list<int>, types: array<int, string>, options: array<int, list<int>>}
     */
    public function build(Quiz $quiz): array
    {
        $rows = DB::table('quiz_questions')
            ->join('questions', 'questions.id', '=', 'quiz_questions.question_id')
            ->where('quiz_questions.quiz_id', $quiz->getKey())
            ->whereNull('questions.deleted_at')
            ->orderBy('quiz_questions.position')
            ->get(['questions.id', 'questions.type']);

        $ids = array_values(array_map(fn ($id): int => (int) $id, $rows->pluck('id')->all()));
        $types = [];
        foreach ($rows as $row) {
            $types[(int) $row->id] = (string) $row->type;
        }

        if ($quiz->shuffle_questions) {
            $ids = array_values(Arr::shuffle($ids));
        }
        if ($quiz->questions_per_attempt !== null) {
            $ids = array_slice($ids, 0, $quiz->questions_per_attempt);
        }

        return ['questions' => $ids, 'types' => array_intersect_key($types, array_flip($ids)), 'options' => $this->options($quiz, $ids, $types)];
    }

    /**
     * @param  list<int>  $ids
     * @param  array<int, string>  $types
     * @return array<int, list<int>>
     */
    private function options(Quiz $quiz, array $ids, array $types): array
    {
        $byQuestion = QuestionOption::query()->whereIn('question_id', $ids)->orderBy('position')->get(['id', 'question_id'])->groupBy('question_id');
        $result = [];
        foreach ($ids as $id) {
            $type = QuestionType::from($types[$id]);
            if (! $type->picksOption()) {
                continue;
            }
            $optionIds = array_values(array_map(fn ($o): int => (int) $o, ($byQuestion[$id] ?? collect())->pluck('id')->all()));
            // Hanya pilihan ganda yang diacak; Benar/Salah tetap berurutan.
            $result[$id] = ($quiz->shuffle_options && $type === QuestionType::MultipleChoice) ? array_values(Arr::shuffle($optionIds)) : $optionIds;
        }

        return $result;
    }
}
