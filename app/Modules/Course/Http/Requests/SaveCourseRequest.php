<?php

declare(strict_types=1);

namespace App\Modules\Course\Http\Requests;

use App\Core\Scope\NullableBranchInput;
use App\Modules\Course\Enums\CourseContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveCourseRequest extends FormRequest
{
    use NullableBranchInput;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('courses', 'code')->ignore($this->route('id'))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'objectives' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['nullable', Rule::exists('course_categories', 'id')->whereNull('deleted_at')],
            'context' => ['required', Rule::enum(CourseContext::class)],
            'organization_id' => ['required', Rule::exists('organizations', 'id')->whereNull('deleted_at')],
            'is_template' => ['sometimes', 'boolean'],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->whereNull('deleted_at')],
            'thumbnail' => [
                'nullable', 'file',
                'max:'.config('learning.thumbnail.max_kb'),
                'extensions:'.implode(',', config('learning.thumbnail.extensions')),
                'mimetypes:'.implode(',', config('learning.thumbnail.mimes')),
            ],
        ];
    }
}
