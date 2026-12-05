<?php

declare(strict_types=1);

namespace App\Modules\Audit;

use App\Core\Module\Module as BaseModule;

final class Module extends BaseModule
{
    public function key(): string
    {
        return 'audit';
    }

    public function name(): string
    {
        return 'Audit Trail';
    }

    public function description(): string
    {
        return 'Pencatatan perubahan data ke activity_logs (kepatuhan UU PDP).';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 90;
    }

    /** Tanpa halaman dan tanpa izin: modul ini hanya menulis jejak audit (ActivityLogger). */
    public function abilities(): array
    {
        return [];
    }
}
