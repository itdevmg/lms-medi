<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Services;

use App\Core\Crud\CrudService;
use App\Models\User;
use App\Modules\Course\Enums\CourseContext;
use App\Modules\Course\Models\Course;
use App\Modules\Curriculum\Models\CurriculumItem;
use App\Modules\Organization\Models\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<CurriculumItem> */
final class CurriculumService extends CrudService
{
    protected const string LOG_NAME = 'curriculum';

    protected const string ENTITY = 'curriculum_item';

    protected const array SEARCHABLE = [];

    protected const array SORTABLE = ['created_at'];

    protected const string DEFAULT_SORT = 'created_at';

    protected const array FILTERABLE = ['study_program_id', 'semester_id'];

    protected const array WITH = ['studyProgram:id,name,code', 'semester:id,name,academic_year_id', 'semester.academicYear:id,name', 'course:id,code,title'];

    protected function model(): string
    {
        return CurriculumItem::class;
    }

    /**
     * Course akademik terbit sebagai pilihan paket (beserta organisasinya).
     *
     * @return array<int, array{value: string, label: string, organization_id: string}>
     */
    public function courseOptions(): array
    {
        return Course::query()->where('context', CourseContext::Academic->value)->where('status', 'published')->orderBy('code')->get(['id', 'code', 'title', 'organization_id'])
            ->map(fn (Course $c): array => ['value' => (string) $c->id, 'label' => "{$c->code} — {$c->title}", 'organization_id' => (string) $c->organization_id])->values()->all();
    }

    public function create(array $data, User $actor): Model
    {
        $program = StudyProgram::query()->findOrFail((int) $data['study_program_id']);
        $data['organization_id'] = $program->organization_id;

        return parent::create($data, $actor);
    }

    protected function guardSave(array $data, ?Model $record): void
    {
        $course = Course::query()->findOrFail((int) $data['course_id']);
        throw_unless($course->isPublished(), ValidationException::withMessages(['course_id' => 'Hanya course yang sudah Published yang dapat masuk paket.']));
        throw_if($course->organization_id !== $data['organization_id'], ValidationException::withMessages(['course_id' => 'Course harus milik organisasi program studi ini.']));

        $exists = CurriculumItem::query()->where('study_program_id', $data['study_program_id'])->where('semester_id', $data['semester_id'])->where('course_id', $course->id)->exists();
        throw_if($exists && $record === null, ValidationException::withMessages(['course_id' => 'Course sudah ada dalam paket ini.']));
    }

    /** @param  CurriculumItem  $record */
    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'study_program_id' => (string) $record->study_program_id,
            'program_label' => "{$record->studyProgram->code} — {$record->studyProgram->name}",
            'semester_id' => (string) $record->semester_id,
            'semester_label' => "{$record->semester->name} {$record->semester->academicYear->name}",
            'course_id' => (string) $record->course_id,
            'course_label' => "{$record->course->code} — {$record->course->title}",
        ];
    }
}
