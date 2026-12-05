<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Http\Requests;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ChangeEnrollmentStatusRequest extends FormRequest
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
            'status' => ['required', Rule::enum(EnrollmentStatus::class)],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
