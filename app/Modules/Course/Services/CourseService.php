<?php

declare(strict_types=1);

namespace App\Modules\Course\Services;

use App\Core\Crud\CrudService;
use App\Core\Scope\ScopeGuard;
use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\Course\Enums\CourseStatus;
use App\Modules\Course\Models\Course;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<Course> */
final class CourseService extends CrudService
{
    protected const string LOG_NAME = 'course';

    protected const string ENTITY = 'course';

    protected const array SEARCHABLE = ['code', 'title'];

    protected const array SORTABLE = ['code', 'title', 'status', 'created_at'];

    protected const string DEFAULT_SORT = 'code';

    protected const array FILTERABLE = ['context', 'status', 'category_id', 'organization_id', 'branch_id', 'is_template'];

    protected const array WITH = ['category:id,name', 'organization:id,name', 'branch:id,name'];

    public function __construct(
        ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
    ) {
        parent::__construct($audit);
    }

    protected function model(): string
    {
        return Course::class;
    }

    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'code' => $record->code,
            'title' => $record->title,
            'description' => $record->description ?? '',
            'objectives' => $record->objectives ?? '',
            'category_id' => $record->category_id === null ? '' : (string) $record->category_id,
            'category_name' => $record->category?->name,
            'organization_id' => $record->organization_id === null ? '' : (string) $record->organization_id,
            'organization_name' => $record->organization?->name,
            'branch_id' => $record->branch_id === null ? '' : (string) $record->branch_id,
            'branch_name' => $record->branch?->name,
            'context' => $record->context->value,
            'context_label' => $record->context->label(),
            'status' => $record->status->value,
            'status_label' => $record->status->label(),
            'is_template' => $record->is_template ? '1' : '0',
            'has_thumbnail' => $record->thumbnail_path !== null,
        ];
    }

    /** Thumbnail baru disimpan dengan nama acak; berkas lama tetap di storage (tidak dihapus tanpa izin pengguna). */
    protected function afterSave(Model $record, array $data): void
    {
        $file = $data['thumbnail'] ?? null;
        if (! $file instanceof UploadedFile) {
            return;
        }

        $disk = (string) config('learning.disk');
        $path = Storage::disk($disk)->putFileAs("courses/{$record->getKey()}/thumbnails", $file, Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension()));
        $record->forceFill(['thumbnail_path' => $path])->save();

        $this->audit->log('course', 'course.thumbnail_changed', $record, [], Auth::user());
    }

    /** Course baru selalu Draft dan mencatat pembuatnya. */
    protected function creationAttributes(User $actor): array
    {
        return ['status' => CourseStatus::Draft, 'created_by' => $actor->getKey()];
    }

    public function create(array $data, User $actor): Model
    {
        return parent::create($this->normalize($data), $actor);
    }

    public function update(int $id, array $data, User $actor): Model
    {
        return parent::update($id, $this->normalize($data), $actor);
    }

    /** Organisasi wajib; cabang opsional (kosong = course pusat/template). Pengguna harus mencakup tujuan. */
    protected function guardSave(array $data, ?Model $record): void
    {
        $this->scopeGuard->check((int) $data['organization_id'], $data['branch_id'] === null ? null : (int) $data['branch_id']);
        $this->guardTemplate($data, $record);
    }

    /**
     * Template pusat (M4b): hanya pemegang `course.template` yang boleh menandai/melepas, dan template harus course
     * pusat (tanpa cabang). Perubahan tanda berdampak ke semua kelas pemakai, sehingga tercatat di audit.
     *
     * @param  array<string, mixed>  $data
     * @param  Course|null  $record
     */
    private function guardTemplate(array $data, ?Model $record): void
    {
        $current = $record !== null && $record->is_template;
        $wants = array_key_exists('is_template', $data) ? (bool) $data['is_template'] : $current;

        if ($wants !== $current) {
            $user = Auth::user();
            throw_if($user !== null && ! $user->can('course.template'), ValidationException::withMessages(['is_template' => 'Hanya pengelola template pusat yang boleh mengubah status template.']));
        }

        throw_if($wants && filled($data['branch_id'] ?? null), ValidationException::withMessages(['is_template' => 'Template pusat tidak boleh terikat pada satu cabang.']));
    }

    /**
     * Course yang pernah dipublikasikan punya riwayat pembelajaran: hanya Draft yang boleh dihapus,
     * selebihnya diarsipkan. (Class hanya dapat dibuat untuk course Published, sehingga Draft tidak pernah punya class.)
     */
    protected function guardDelete(Model $record): void
    {
        throw_unless(
            $record->status === CourseStatus::Draft,
            ValidationException::withMessages(['record' => 'Hanya course berstatus Draft yang dapat dihapus. Gunakan Arsipkan untuk course lain.']),
        );
    }

    public function transition(int $id, CourseStatus $to, User $actor): void
    {
        $course = $this->find($id);
        $from = $course->status;

        throw_unless($from->canBecome($to), ValidationException::withMessages([
            'record' => "Course berstatus {$from->label()} tidak dapat dijadikan {$to->label()}.",
        ]));

        DB::transaction(function () use ($course, $from, $to, $actor): void {
            $course->forceFill(['status' => $to])->save();

            $this->audit->log('course', 'course.status_changed', $course, ['old' => ['status' => $from->value], 'new' => ['status' => $to->value]], $actor);
        });
    }

    /**
     * Course Published untuk dipilih saat membuat class.
     *
     * @return array<int, array{value: string, label: string, organization_id: string}>
     */
    public function publishedOptions(): array
    {
        return Course::query()->where('status', CourseStatus::Published)->orderBy('code')->get(['id', 'code', 'title', 'organization_id'])
            ->map(fn (Course $c): array => ['value' => (string) $c->id, 'label' => "{$c->code} — {$c->title}", 'organization_id' => (string) $c->organization_id])->values()->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        foreach (['category_id', 'description', 'objectives', 'branch_id'] as $key) {
            $data[$key] = blank($data[$key] ?? null) ? null : $data[$key];
        }
        if (array_key_exists('is_template', $data)) {
            $data['is_template'] = filter_var($data['is_template'], FILTER_VALIDATE_BOOLEAN);
        }

        return $data;
    }
}
