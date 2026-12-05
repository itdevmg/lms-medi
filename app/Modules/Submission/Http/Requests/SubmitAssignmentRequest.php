<?php

declare(strict_types=1);

namespace App\Modules\Submission\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitAssignmentRequest extends FormRequest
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
        $allowed = config('learning.files.submission');

        return [
            'body' => ['nullable', 'string', 'max:20000'],
            'url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'file' => [
                'nullable',
                'file',
                'max:'.config('learning.submission_max_kb'),
                'extensions:'.implode(',', $allowed['extensions']),
                'mimetypes:'.implode(',', $allowed['mimes']),
            ],
        ];
    }
}
