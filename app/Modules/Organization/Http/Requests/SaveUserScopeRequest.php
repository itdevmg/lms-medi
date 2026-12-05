<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Requests;

use App\Core\Scope\NullableBranchInput;
use App\Modules\Organization\Models\UserScope;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveUserScopeRequest extends FormRequest
{
    use NullableBranchInput;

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
            'user_id' => ['required', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'organization_id' => ['required', Rule::exists('organizations', 'id')->whereNull('deleted_at')],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * Pasangan (pengguna, organisasi, cabang) harus unik; cabang kosong = semua cabang.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function ($validator): void {
            $exists = UserScope::query()
                ->where('user_id', $this->input('user_id'))
                ->where('organization_id', $this->input('organization_id'))
                ->where('branch_id', blank($this->input('branch_id')) ? null : $this->input('branch_id'))
                ->exists();

            if ($exists) {
                $validator->errors()->add('user_id', 'Cakupan ini sudah diberikan kepada pengguna tersebut.');
            }
        }];
    }
}
