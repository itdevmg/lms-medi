<?php

declare(strict_types=1);

namespace App\Modules\Grading\Services;

use App\Modules\Attempt\Models\QuizAnswer;
use App\Modules\Attempt\Models\QuizAttempt;
use App\Modules\Question\Models\Question;

/**
 * Query murni (CQS) rincian attempt untuk PENGAJAR: jawaban peserta berdampingan dengan kunci jawaban.
 * Hanya dipakai pada halaman pengelola class; peserta tidak pernah menerima data ini.
 */
final class AttemptReviewQuery
{
    /** @return array<string, mixed> */
    public function show(QuizAttempt $attempt): array
    {
        $questions = Question::withoutGlobalScopes()->with(['options' => fn ($q) => $q->withTrashed()])->whereIn('id', $attempt->layout['questions'])->get()->keyBy('id');
        $answers = QuizAnswer::query()->where('attempt_id', $attempt->getKey())->get()->keyBy('question_id');

        $items = [];
        foreach ($attempt->layout['questions'] as $id) {
            $question = $questions[$id];
            $answer = $answers->get($id);
            $chosen = $answer?->option_id === null ? null : $question->options->firstWhere('id', $answer->option_id)?->body;

            $items[] = [
                'question_id' => $id,
                'type' => $question->type->value,
                'type_label' => $question->type->label(),
                'body' => $question->body,
                'max_points' => $question->points,
                'answer' => $chosen ?? ($answer->text ?? ''),
                'key' => $question->type->value === 'essay' ? [] : $question->options->where('is_correct', true)->pluck('body')->values()->all(),
                'is_correct' => $answer?->is_correct,
                'points' => $answer?->points === null ? null : (float) $answer->points,
                'feedback' => $answer->feedback ?? '',
            ];
        }

        return [
            'id' => $attempt->id,
            'quiz_id' => $attempt->quiz_id,
            'quiz_title' => $attempt->quiz->title,
            'student' => $attempt->user->only(['name', 'email']),
            'attempt_no' => $attempt->attempt_no,
            'status' => $attempt->status->value,
            'status_label' => $attempt->status->label(),
            'timed_out' => $attempt->timed_out,
            'score' => $attempt->score === null ? null : (float) $attempt->score,
            'max_score' => $attempt->max_score === null ? null : (float) $attempt->max_score,
            'items' => $items,
        ];
    }
}
