<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (in_array($this->input('course_module_id'), ['none', ''], true)) {
            $this->merge(['course_module_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'class_id' => $creating ? ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')] : ['prohibited'],
            'course_module_id' => ['nullable', 'integer', Rule::exists('course_modules', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:20000'],
            'time_limit_min' => ['nullable', 'integer', 'between:1,600'],
            'max_attempts' => ['required', 'integer', 'between:1,20'],
            'passing_score' => ['required', 'integer', 'between:0,100'],
            'available_from' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'available_until' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'shuffle_questions' => ['required', 'boolean'],
            'shuffle_options' => ['required', 'boolean'],
            'questions_per_attempt' => ['nullable', 'integer', 'between:1,500'],
            'is_published' => ['required', 'boolean'],
            'question_ids' => ['nullable', 'array', 'max:500'],
            'question_ids.*' => ['integer', 'distinct', Rule::exists('questions', 'id')->whereNull('deleted_at')],
        ];
    }
}
