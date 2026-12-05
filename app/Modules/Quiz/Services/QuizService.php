<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Services;

use App\Core\Crud\CrudService;
use App\Core\Scope\ScopeGuard;
use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Question\Models\Question;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<Quiz> */
final class QuizService extends CrudService
{
    protected const string LOG_NAME = 'quiz';

    protected const string ENTITY = 'quiz';

    protected const array SEARCHABLE = ['title'];

    protected const array SORTABLE = ['title', 'available_from', 'created_at'];

    protected const string DEFAULT_SORT = 'created_at';

    protected const array FILTERABLE = ['class_id', 'is_published'];

    protected const array WITH = ['classRoom:id,name,course_id,branch_id', 'classRoom.course:id,code,title', 'questions:id,body,type,points'];

    /** Pengaturan yang memengaruhi hasil ujian: dikunci setelah ada yang mengerjakan. */
    private const array LOCKED_AFTER_ATTEMPTS = ['time_limit_min', 'max_attempts', 'shuffle_questions', 'shuffle_options', 'questions_per_attempt', 'question_ids'];

    public function __construct(
        ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
    ) {
        parent::__construct($audit);
    }

    protected function model(): string
    {
        return Quiz::class;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginateFor(User $actor, array $filters): LengthAwarePaginator
    {
        return $this->paginate($filters, fn (Builder $query) => $actor->can('class.update') ? null : $query->whereIn(
            'class_id',
            ClassRoom::query()->whereHas('instructors', fn ($i) => $i->whereKey($actor->getKey()))->select('id'),
        ));
    }

    /** Akses ke satu quiz selalu melewati hak mengelola class-nya (Anti-IDOR). */
    public function find(int $id): Model
    {
        $quiz = parent::find($id);
        Gate::authorize('manage', $quiz);

        return $quiz;
    }

    /**
     * Soal bank dari course class ini (untuk dipasang di quiz), dengan pencarian.
     *
     * @return array{data: array<int, array{value: string, label: string}>, has_more: bool}
     */
    public function questionOptions(ClassRoom $class, string $term, int $limit = 20): array
    {
        $questions = Question::query()
            ->where('course_id', $class->course_id)
            ->when($term !== '', fn (Builder $q) => $q->where('body', 'like', "%{$term}%"))
            ->orderBy('id')
            ->limit($limit + 1)
            ->get(['id', 'body', 'type', 'points']);

        return [
            'data' => $questions->take($limit)->map(fn (Question $q): array => $this->questionOption($q))->values()->all(),
            'has_more' => $questions->count() > $limit,
        ];
    }

    public function create(array $data, User $actor): Model
    {
        return parent::create($this->normalize($data, (int) $data['class_id']), $actor);
    }

    public function update(int $id, array $data, User $actor): Model
    {
        // Class tidak dapat dipindah setelah dibuat.
        return parent::update($id, $this->normalize($data, $this->find($id)->class_id), $actor);
    }

    protected function guardSave(array $data, ?Model $record): void
    {
        $class = ClassRoom::query()->findOrFail((int) $data['class_id']);
        Gate::authorize('manage', $class);
        $this->scopeGuard->check($class->organization_id, $class->branch_id, 'class_id');

        $valid = Question::query()->where('course_id', $class->course_id)->whereIn('id', $data['question_ids'])->count();
        throw_unless($valid === count($data['question_ids']), ValidationException::withMessages(['question_ids' => 'Semua soal harus berasal dari bank soal course class ini.']));
        throw_if(
            $data['course_module_id'] !== null && ! CourseModule::query()->whereKey($data['course_module_id'])->where('course_id', $class->course_id)->exists(),
            ValidationException::withMessages(['course_module_id' => 'Modul harus bagian dari course class ini.']),
        );
        throw_if($data['is_published'] && $data['question_ids'] === [], ValidationException::withMessages(['question_ids' => 'Quiz yang diterbitkan membutuhkan minimal satu soal.']));
        throw_if(
            $data['questions_per_attempt'] !== null && $data['questions_per_attempt'] > count($data['question_ids']),
            ValidationException::withMessages(['questions_per_attempt' => 'Jumlah soal per attempt melebihi jumlah soal yang dipilih.']),
        );
        throw_if(
            $data['available_from'] !== null && $data['available_until'] !== null && $data['available_until'] <= $data['available_from'],
            ValidationException::withMessages(['available_until' => 'Waktu tutup harus setelah waktu buka.']),
        );

        /** @var Quiz|null $record */
        if ($record !== null && $record->hasAttempts()) {
            $current = $this->snapshot($record);
            $changed = array_filter(self::LOCKED_AFTER_ATTEMPTS, fn (string $key): bool => ($data[$key] ?? null) != ($current[$key] ?? null));
            throw_if($changed !== [], ValidationException::withMessages(['time_limit_min' => 'Quiz sudah dikerjakan: soal, batas waktu, batas attempt, dan pengacakan tidak dapat diubah.']));
        }
    }

    protected function creationAttributes(User $actor): array
    {
        return ['created_by' => $actor->getKey()];
    }

    protected function afterSave(Model $record, array $data): void
    {
        /** @var Quiz $record */
        $sync = [];
        foreach (array_values($data['question_ids']) as $index => $id) {
            $sync[$id] = ['position' => $index + 1];
        }
        $record->questions()->sync($sync);
        $record->load('questions:id,body,type,points');
    }

    /** @param  Quiz  $record */
    protected function snapshot(Model $record): array
    {
        return parent::snapshot($record) + ['question_ids' => $record->questions->pluck('id')->map(fn ($id): int => (int) $id)->all()];
    }

    /** @param  Quiz  $record */
    protected function present(Model $record): array
    {
        $class = $record->classRoom;

        return [
            'id' => $record->id,
            'class_id' => (string) $record->class_id,
            'class_label' => "{$class->course->code} — {$class->name}",
            'course_module_id' => $record->course_module_id === null ? '' : (string) $record->course_module_id,
            'title' => $record->title,
            'instructions' => $record->instructions ?? '',
            'time_limit_min' => $record->time_limit_min === null ? '' : (string) $record->time_limit_min,
            'max_attempts' => (string) $record->max_attempts,
            'passing_score' => (string) $record->passing_score,
            'available_from' => $record->available_from?->format('Y-m-d\TH:i') ?? '',
            'available_until' => $record->available_until?->format('Y-m-d\TH:i') ?? '',
            'shuffle_questions' => $record->shuffle_questions ? '1' : '0',
            'shuffle_options' => $record->shuffle_options ? '1' : '0',
            'questions_per_attempt' => $record->questions_per_attempt === null ? '' : (string) $record->questions_per_attempt,
            'is_published' => $record->is_published ? '1' : '0',
            'question_count' => $record->questions->count(),
            'questions' => $record->questions->map(fn (Question $q): array => $this->questionOption($q))->values()->all(),
        ];
    }

    /** @return array{value: string, label: string} */
    private function questionOption(Question $q): array
    {
        return ['value' => (string) $q->id, 'label' => '['.$q->type->label().'] '.mb_strimwidth($q->body, 0, 80, '…')." ({$q->points} poin)"];
    }

    /**
     * Organisasi/cabang dari class (bukan input); kolom opsional yang kosong menjadi null; soal menjadi daftar id.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data, int $classId): array
    {
        $class = ClassRoom::query()->findOrFail($classId);
        $data['class_id'] = $classId;
        $data['organization_id'] = $class->organization_id;
        $data['branch_id'] = $class->branch_id;
        foreach (['course_module_id', 'instructions', 'time_limit_min', 'available_from', 'available_until', 'questions_per_attempt'] as $key) {
            $data[$key] = blank($data[$key] ?? null) ? null : $data[$key];
        }
        foreach (['course_module_id', 'time_limit_min', 'questions_per_attempt'] as $key) {
            $data[$key] = $data[$key] === null ? null : (int) $data[$key];
        }
        $data['is_published'] = (bool) $data['is_published'];
        $data['question_ids'] = array_values(array_unique(array_map('intval', $data['question_ids'] ?? [])));

        return $data;
    }
}
