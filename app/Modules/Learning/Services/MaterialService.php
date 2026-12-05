<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Models\LearningMaterial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class MaterialService extends OutlineItemService
{
    public function __construct(
        ActivityLogger $audit,
        Sequencer $sequence,
        private readonly LessonService $lessons,
        private readonly HtmlSanitizer $html,
        private readonly VideoEmbed $video,
        private readonly ClassRoomService $classes,
    ) {
        parent::__construct($audit, $sequence);
    }

    protected function entity(): string
    {
        return 'material';
    }

    protected function siblings(Model $item): Builder
    {
        return LearningMaterial::query()->where('lesson_id', $item->getAttribute('lesson_id'));
    }

    public function classIdOf(Model $item): ?int
    {
        /** @var LearningMaterial $item */
        return $item->class_id;
    }

    public function courseIdOf(Model $item): int
    {
        /** @var LearningMaterial $item */
        return $item->lesson->courseModule->course_id;
    }

    /**
     * Batas unggah untuk ditampilkan di form (sumber: config; validasi sebenarnya di FormRequest).
     *
     * @return array{max_kb: int, extensions: array<string, list<string>>}
     */
    public function uploadLimits(): array
    {
        $extensions = [];
        foreach ((array) config('learning.files') as $type => $rule) {
            $extensions[(string) $type] = array_values((array) $rule['extensions']);
        }

        return ['max_kb' => (int) config('learning.max_upload_kb'), 'extensions' => $extensions];
    }

    public function find(int $id): LearningMaterial
    {
        return LearningMaterial::query()->with(['lesson.courseModule:id,course_id,title,is_published', 'classRoom:id,name'])->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $data  type, title, body, url
     */
    public function create(int $lessonId, array $data, ?UploadedFile $file, User $actor): LearningMaterial
    {
        $courseId = $this->lessons->find($lessonId)->courseModule->course_id;
        $type = MaterialType::from($data['type']);
        [$fill, $attributes] = $this->contentFor($type, $data, $file, $courseId);
        $classId = filled($data['class_id'] ?? null) ? (int) $data['class_id'] : null;
        throw_if($classId !== null && ! $this->classes->belongsToCourse($classId, $courseId), ValidationException::withMessages(['class_id' => 'Class bukan bagian dari course ini.']));

        $material = $this->insert(
            new LearningMaterial,
            LearningMaterial::query()->where('lesson_id', $lessonId),
            ['lesson_id' => $lessonId, 'class_id' => $classId, 'created_by' => $actor->getKey()] + $attributes,
            $fill,
            $actor,
        );
        assert($material instanceof LearningMaterial);

        return $material;
    }

    /**
     * Tipe materi tidak dapat diubah. Berkas baru menggantikan metadata; berkas lama tetap di storage
     * (tidak dihapus tanpa izin pengguna).
     *
     * @param  array<string, mixed>  $data
     */
    public function update(LearningMaterial $material, array $data, ?UploadedFile $file, User $actor): void
    {
        $courseId = $material->lesson->courseModule->course_id;
        [$fill, $attributes] = $this->contentFor($material->type, $data, $file, $courseId, $material);

        $this->persist($material, $fill, $actor, $attributes);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} [atribut Fillable, atribut sistem]
     */
    private function contentFor(MaterialType $type, array $data, ?UploadedFile $file, int $courseId, ?LearningMaterial $existing = null): array
    {
        $fill = ['title' => $data['title']];
        if ($existing === null) {
            $fill['type'] = $type;
        }
        $fill['body'] = $type === MaterialType::RichText ? $this->html->clean($data['body'] ?? null) : null;
        $fill['url'] = $type->isLink() ? $this->checkedUrl($type, (string) ($data['url'] ?? '')) : null;

        throw_if($type === MaterialType::RichText && $fill['body'] === null, ValidationException::withMessages(['body' => 'Isi materi tidak boleh kosong.']));

        if (! $type->isFile()) {
            return [$fill, []];
        }

        throw_if($file === null && $existing === null, ValidationException::withMessages(['file' => 'Berkas wajib diunggah.']));

        return [$fill, $file === null ? [] : $this->store($file, $courseId)];
    }

    /** Defense-in-depth selain FormRequest: hanya https, dan video hanya dari host tepercaya. */
    private function checkedUrl(MaterialType $type, string $url): string
    {
        $valid = parse_url($url, PHP_URL_SCHEME) === 'https'
            && ($type !== MaterialType::Video || $this->video->resolve($url) !== null);

        throw_unless($valid, ValidationException::withMessages(['url' => $type === MaterialType::Video
            ? 'Tautan video harus https dari YouTube (youtube.com atau youtu.be).'
            : 'Tautan harus berawalan https.']));

        return $url;
    }

    /**
     * Menyimpan ke disk privat dengan nama acak; nama asli hanya metadata.
     *
     * @return array<string, mixed>
     */
    private function store(UploadedFile $file, int $courseId): array
    {
        $disk = (string) config('learning.disk');
        $extension = strtolower($file->getClientOriginalExtension());
        $path = Storage::disk($disk)->putFileAs("courses/{$courseId}/materials", $file, Str::uuid()->toString().'.'.$extension);

        return [
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ];
    }
}
