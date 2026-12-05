<?php

declare(strict_types=1);

namespace App\Modules\ClassRoom\Http\Requests;

use App\Core\Scope\NullableBranchInput;
use App\Modules\ClassRoom\Enums\ClassStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveClassRequest extends FormRequest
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
            'course_id' => ['required', Rule::exists('courses', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:100', Rule::unique('classes', 'name')->where('course_id', $this->input('course_id'))->ignore($this->route('id'))],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->whereNull('deleted_at')],
            'semester_id' => ['nullable', Rule::exists('semesters', 'id')->whereNull('deleted_at')],
            'capacity' => ['nullable', 'integer', 'between:1,10000'],
            'status' => ['required', Rule::enum(ClassStatus::class)],
            'instructor_ids' => ['required', 'array', 'min:1'],
            'instructor_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')->whereNull('deleted_at')],
        ];
    }
}
