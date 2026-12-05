<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Pengguna hanya boleh mengubah nama; email dan role dikelola Super Admin. */
final class UpdateProfileRequest extends FormRequest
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
        return ['name' => ['required', 'string', 'max:255']];
    }
}
