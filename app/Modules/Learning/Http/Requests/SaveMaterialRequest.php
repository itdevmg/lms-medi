<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Requests;

use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Models\LearningMaterial;
use App\Modules\Learning\Services\VideoEmbed;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Aturan bergantung pada tipe materi. Tipe hanya ditetapkan saat membuat; saat mengubah, tipe dibaca dari
 * database (bukan dari input) dan field `type` ditolak.
 */
final class SaveMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $type = $creating
            ? MaterialType::tryFrom((string) $this->input('type'))
            : LearningMaterial::query()->find((int) $this->route('id'))?->type;

        return [
            'type' => $creating ? ['required', Rule::enum(MaterialType::class)] : ['prohibited'],
            // Materi lokal: milik satu class (hanya ditetapkan saat membuat; kosong/"core" = materi inti).
            'class_id' => $creating ? ['nullable', Rule::exists('classes', 'id')->whereNull('deleted_at')] : ['prohibited'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:200000'],
            'url' => $this->urlRules($type),
            'file' => $this->fileRules($type, $creating),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (in_array($this->input('class_id'), ['core', '', null], true)) {
            $this->merge(['class_id' => null]);
        }
    }

    /** @return list<mixed> */
    private function urlRules(?MaterialType $type): array
    {
        if ($type === null || ! $type->isLink()) {
            return ['prohibited'];
        }

        $rules = ['required', 'string', 'max:2048', 'url:https'];
        if ($type === MaterialType::Video) {
            $rules[] = function (string $attribute, mixed $value, Closure $fail): void {
                if (! app(VideoEmbed::class)->isAllowedHost((string) $value)) {
                    $fail('Tautan video harus dari YouTube (youtube.com atau youtu.be).');
                }
            };
        }

        return $rules;
    }

    /** @return list<mixed> */
    private function fileRules(?MaterialType $type, bool $creating): array
    {
        if ($type === null || ! $type->isFile()) {
            return ['prohibited'];
        }

        $allowed = config("learning.files.{$type->value}");

        return [
            $creating ? 'required' : 'nullable',
            'file',
            'max:'.config('learning.max_upload_kb'),
            'extensions:'.implode(',', $allowed['extensions']),
            'mimetypes:'.implode(',', $allowed['mimes']),
        ];
    }
}
