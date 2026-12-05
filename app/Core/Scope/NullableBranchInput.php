<?php

declare(strict_types=1);

namespace App\Core\Scope;

/**
 * Untuk FormRequest dengan `branch_id` opsional: dropdown mengirim "none" (tanpa cabang / semua cabang);
 * di sini diubah menjadi null sebelum validasi.
 */
trait NullableBranchInput
{
    protected function prepareForValidation(): void
    {
        if (in_array($this->input('branch_id'), ['none', '', null], true)) {
            $this->merge(['branch_id' => null]);
        }
    }
}
