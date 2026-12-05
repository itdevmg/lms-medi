<?php

declare(strict_types=1);

namespace App\Modules\Grading\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class GradeEssaysRequest extends FormRequest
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
            'grades' => ['required', 'array', 'min:1', 'max:200'],
            'grades.*.points' => ['required', 'numeric', 'min:0', 'max:1000'],
            'grades.*.feedback' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
