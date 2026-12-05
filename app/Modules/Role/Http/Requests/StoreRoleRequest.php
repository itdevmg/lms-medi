<?php

declare(strict_types=1);

namespace App\Modules\Role\Http\Requests;

use App\Modules\Role\Enums\BuiltInRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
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
            'name' => [
                'required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($this->route('role')),
                Rule::notIn(BuiltInRole::names()),
            ],
            'permissions' => ['array'],
            'permissions.*' => ['string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Nama role hanya boleh huruf kecil, angka, dan underscore (contoh: kepala_unit).',
            'name.not_in' => 'Nama ini dipakai role bawaan sistem.',
            'name.unique' => 'Nama role sudah digunakan.',
        ];
    }
}
