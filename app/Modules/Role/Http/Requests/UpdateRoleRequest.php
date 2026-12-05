<?php

declare(strict_types=1);

namespace App\Modules\Role\Http\Requests;

use App\Modules\Role\Enums\BuiltInRole;
use Spatie\Permission\Models\Role;

final class UpdateRoleRequest extends StoreRoleRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        /** @var Role $role */
        $role = $this->route('role');

        // Nama role bawaan dikunci; nilai kiriman diabaikan oleh service.
        if (BuiltInRole::isBuiltIn($role->name)) {
            $rules['name'] = ['sometimes', 'string'];
        }

        return $rules;
    }
}
