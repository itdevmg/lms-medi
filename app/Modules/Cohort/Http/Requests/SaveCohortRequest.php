<?php

declare(strict_types=1);

namespace App\Modules\Cohort\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveCohortRequest extends FormRequest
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
        return [
            'study_program_id' => ['required', 'integer', Rule::exists('study_programs', 'id')->whereNull('deleted_at')],
            'cohort_year' => ['required', 'integer', 'between:2000,2100'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->whereNull('deleted_at')],
            'name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
