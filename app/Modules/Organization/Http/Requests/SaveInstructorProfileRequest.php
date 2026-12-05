<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Requests;

use App\Core\Scope\NullableBranchInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveInstructorProfileRequest extends FormRequest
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
        $id = $this->route('id');

        return [
            'user_id' => [$this->isMethod('post') ? 'required' : 'prohibited', Rule::exists('users', 'id')->whereNull('deleted_at'), Rule::unique('instructor_profiles', 'user_id')],
            'employee_number' => ['required', 'string', 'max:30', Rule::unique('instructor_profiles', 'employee_number')->ignore($id)],
            'organization_id' => ['required', Rule::exists('organizations', 'id')->whereNull('deleted_at')],
        ];
    }
}
