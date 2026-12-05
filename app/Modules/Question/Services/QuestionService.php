<?php

declare(strict_types=1);

namespace App\Modules\Question\Services;

use App\Core\Crud\CrudService;
use App\Models\User;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Course\Models\Course;
use App\Modules\Question\Enums\QuestionType;
use App\Modules\Question\Models\Question;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<Question> */
final class QuestionService extends CrudService
{
    protected const string LOG_NAME = 'question';

    protected const string ENTITY = 'question';

    protected const array SEARCHABLE = ['body'];

    protected const array SORTABLE = ['created_at', 'points', 'type'];

    protected const string DEFAULT_SORT = 'created_at';

    protected const array FILTERABLE = ['course_id', 'type'];

    protected const array WITH = ['course:id,code,title', 'options'];

    protected function model(): string
    {
        return Question::class;
    }

    /**
     * Daftar untuk pengelola: admin class melihat seluruh course dalam cakupannya, pengampu hanya course dari class yang diampunya.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginateFor(User $actor, array $filters): LengthAwarePaginator
    {
        return $this->paginate($filters, fn (Builder $query) => $actor->can('class.update') ? null : $query->whereIn(
            'course_id',
            ClassRoom::query()->whereHas('instructors', fn ($i) => $i->whereKey($actor->getKey()))->select('course_id'),
        ));
    }

    /** Akses ke satu soal selalu melewati Policy (Anti-IDOR untuk edit/ubah/hapus). */
    public function find(int $id): Model
    {
        $question = parent::find($id);
        Gate::authorize('manage', $question);

        return $question;
    }

    public function create(array $data, User $actor): Model
    {
        return parent::create($this->normalize($data, QuestionType::from($data['type']), (int) $data['course_id']), $actor);
    }

    public function update(int $id, array $data, User $actor): Model
    {
        // Course dan tipe tidak dapat diubah setelah dibuat.
        $question = $this->find($id);

        return parent::update($id, $this->normalize($data, $question->type, $question->course_id), $actor);
    }

    protected function guardSave(array $data, ?Model $record): void
    {
        $course = Course::query()->findOrFail((int) $data['course_id']);
        // Bank soal dipakai bersama seluruh class course ini (termasuk template pusat tanpa cabang), sehingga hak menulis
        // ditentukan oleh penugasan mengampu course (manageContent), bukan oleh cakupan cabang penulis.
        Gate::authorize('manageContent', $course);

        /** @var Question|null $record */
        throw_if($record?->isInQuiz(), ValidationException::withMessages(['body' => 'Soal sudah dipasang di quiz dan dikunci. Buat soal baru sebagai gantinya.']));

        $this->assertOptions(QuestionType::from($data['type']), $data['options']);
    }

    /** @param  Question  $record */
    protected function guardDelete(Model $record): void
    {
        throw_if($record->isInQuiz(), ValidationException::withMessages(['record' => 'Soal sudah dipasang di quiz dan tidak dapat dihapus.']));
    }

    protected function creationAttributes(User $actor): array
    {
        return ['created_by' => $actor->getKey()];
    }

    protected function afterSave(Model $record, array $data): void
    {
        /** @var Question $record */
        $record->options()->delete(); // soft delete: opsi lama tidak dihapus permanen
        foreach ($data['options'] as $index => $option) {
            $record->options()->create($option + ['position' => $index + 1]);
        }
        $record->load('options');
    }

    /** @param  Question  $record */
    protected function present(Model $record): array
    {
        $options = $record->options;

        return [
            'id' => $record->id,
            'course_id' => (string) $record->course_id,
            'course_label' => "{$record->course->code} — {$record->course->title}",
            'type' => $record->type->value,
            'type_label' => $record->type->label(),
            'body' => $record->body,
            'points' => (string) $record->points,
            'options' => $options->map(fn ($o): array => ['body' => $o->body, 'is_correct' => $o->is_correct])->values()->all(),
            'tf_correct' => $record->type === QuestionType::TrueFalse ? ($options->firstWhere('is_correct', true)?->body === 'Benar' ? 'true' : 'false') : '',
            'locked' => $record->isInQuiz(),
        ];
    }

    /**
     * Course dan tipe tetap; organisasi/cabang diturunkan dari course; opsi diubah ke bentuk baku.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data, QuestionType $type, int $courseId): array
    {
        $course = Course::query()->findOrFail($courseId);
        $data['course_id'] = $courseId;
        $data['type'] = $type->value;
        $data['organization_id'] = $course->organization_id;
        $data['branch_id'] = $course->branch_id;
        $data['options'] = $this->canonicalOptions($type, $data);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{body: string, is_correct: bool}>
     */
    private function canonicalOptions(QuestionType $type, array $data): array
    {
        $given = array_values((array) ($data['options'] ?? []));

        return match ($type) {
            QuestionType::MultipleChoice => array_map(fn ($o): array => ['body' => trim((string) ($o['body'] ?? '')), 'is_correct' => (bool) ($o['is_correct'] ?? false)], $given),
            QuestionType::ShortAnswer => array_map(fn ($o): array => ['body' => trim((string) ($o['body'] ?? '')), 'is_correct' => true], $given),
            QuestionType::TrueFalse => in_array($data['tf_correct'] ?? null, ['true', 'false'], true)
                ? [['body' => 'Benar', 'is_correct' => $data['tf_correct'] === 'true'], ['body' => 'Salah', 'is_correct' => $data['tf_correct'] === 'false']]
                : [],
            QuestionType::Essay => [],
        };
    }

    /** @param  list<array{body: string, is_correct: bool}>  $options */
    private function assertOptions(QuestionType $type, array $options): void
    {
        $blank = in_array('', array_column($options, 'body'), true);
        $correct = count(array_filter($options, fn (array $o): bool => $o['is_correct']));
        $error = match ($type) {
            QuestionType::MultipleChoice => match (true) {
                count($options) < 2 || count($options) > 6 => 'Pilihan ganda membutuhkan 2 sampai 6 opsi.',
                $blank => 'Teks opsi tidak boleh kosong.',
                $correct !== 1 => 'Tandai tepat satu jawaban benar.',
                count(array_unique(array_map('mb_strtolower', array_column($options, 'body')))) !== count($options) => 'Opsi tidak boleh sama.',
                default => null,
            },
            QuestionType::TrueFalse => $options === [] ? 'Pilih jawaban yang benar (Benar atau Salah).' : null,
            QuestionType::ShortAnswer => match (true) {
                count($options) < 1 || count($options) > 5 => 'Isian singkat membutuhkan 1 sampai 5 jawaban yang diterima.',
                $blank => 'Jawaban yang diterima tidak boleh kosong.',
                default => null,
            },
            QuestionType::Essay => null,
        };

        throw_if($error !== null, ValidationException::withMessages(['options' => $error]));
    }
}
