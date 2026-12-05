<?php

declare(strict_types=1);

namespace App\Modules\Organization\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveBranchRequest extends FormRequest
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
            'organization_id' => ['required', Rule::exists('organizations', 'id')->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:30', Rule::unique('branches', 'code')->where('organization_id', $this->input('organization_id'))->ignore($this->route('id'))],
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
