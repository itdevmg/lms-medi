<?php

declare(strict_types=1);

namespace App\Modules\Assignment\Http\Requests;

use App\Modules\Assignment\Enums\LatePolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveAssignmentRequest extends FormRequest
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
            // Class hanya ditetapkan saat membuat.
            'class_id' => $creating ? ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')] : ['prohibited'],
            'course_module_id' => ['nullable', 'integer', Rule::exists('course_modules', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'due_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'max_score' => ['required', 'integer', 'between:1,1000'],
            'late_policy' => ['required', Rule::enum(LatePolicy::class)],
            'late_penalty_percent' => ['nullable', 'integer', 'between:1,100'],
            'allow_resubmit' => ['required', 'boolean'],
            'is_published' => ['required', 'boolean'],
        ];
    }
}
