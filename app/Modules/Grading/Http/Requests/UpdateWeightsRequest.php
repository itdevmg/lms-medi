<?php

declare(strict_types=1);

namespace App\Modules\Grading\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateWeightsRequest extends FormRequest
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
        return ['weights' => ['required', 'array', 'max:200'], 'weights.*' => ['required', 'numeric', 'min:0', 'max:100']];
    }
}
