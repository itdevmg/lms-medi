<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Requests;

use App\Modules\Organization\Enums\Degree;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveStudyProgramRequest extends FormRequest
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
            'organization_id' => ['required', Rule::exists('organizations', 'id')->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:30', Rule::unique('study_programs', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'degree' => ['required', Rule::enum(Degree::class)],
        ];
    }
}
