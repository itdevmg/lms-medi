<?php

declare(strict_types=1);

namespace App\Modules\Grading\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class GradeSubmissionRequest extends FormRequest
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
            'score' => ['required', 'numeric', 'min:0', 'max:100000'],
            'feedback' => ['nullable', 'string', 'max:5000'],
            'return_for_revision' => ['required', 'boolean'],
        ];
    }
}
