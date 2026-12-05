<?php

declare(strict_types=1);

namespace App\Modules\Question\Http\Requests;

use App\Modules\Question\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveQuestionRequest extends FormRequest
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

        return [
            // Course dan tipe hanya ditetapkan saat membuat.
            'course_id' => $creating ? ['required', 'integer', Rule::exists('courses', 'id')->whereNull('deleted_at')] : ['prohibited'],
            'type' => $creating ? ['required', Rule::enum(QuestionType::class)] : ['prohibited'],
            'body' => ['required', 'string', 'max:5000'],
            'points' => ['required', 'integer', 'between:1,100'],
            'tf_correct' => ['nullable', Rule::in(['true', 'false'])],
            'options' => ['nullable', 'array', 'max:6'],
            'options.*.body' => ['nullable', 'string', 'max:500'],
            'options.*.is_correct' => ['nullable', 'boolean'],
        ];
    }
}
