<?php

declare(strict_types=1);

namespace App\Modules\Attempt\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SaveAnswerRequest extends FormRequest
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
            'question_id' => ['required', 'integer'],
            'option_id' => ['nullable', 'integer'],
            'text' => ['nullable', 'string', 'max:20000'],
            'seq' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ];
    }
}
