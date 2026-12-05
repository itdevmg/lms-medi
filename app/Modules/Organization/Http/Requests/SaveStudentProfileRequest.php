<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveStudentProfileRequest extends FormRequest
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
        $id = $this->route('id');

        return [
            // user_id hanya ditetapkan saat membuat; profil yang sudah ada tidak boleh dipindah ke pengguna lain.
            'user_id' => [$this->isMethod('post') ? 'required' : 'prohibited', Rule::exists('users', 'id')->whereNull('deleted_at'), Rule::unique('student_profiles', 'user_id')],
            'nim' => ['required', 'string', 'max:30', Rule::unique('student_profiles', 'nim')->ignore($id)],
            'branch_id' => ['required', Rule::exists('branches', 'id')->whereNull('deleted_at')],
            'study_program_id' => ['required', Rule::exists('study_programs', 'id')->whereNull('deleted_at')],
            'cohort_year' => ['required', 'integer', 'between:1990,'.((int) date('Y') + 1)],
        ];
    }
}
