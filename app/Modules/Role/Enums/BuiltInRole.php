<?php

declare(strict_types=1);

namespace App\Modules\Role\Enums;

use Illuminate\Support\Str;

/**
 * Role bawaan sistem. Nama tidak dapat diubah dan role tidak dapat dihapus.
 */
enum BuiltInRole: string
{
    case SuperAdmin = 'super_admin';
    case AdminCentral = 'admin_central';
    case AdminBranch = 'admin_branch';
    case Instructor = 'instructor';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminCentral => 'Admin Pusat',
            self::AdminBranch => 'Admin Cabang',
            self::Instructor => 'Instructor / Dosen',
            self::Student => 'Student / Mahasiswa',
        };
    }

    /** Label tampilan untuk role bawaan maupun custom. */
    public static function labelFor(string $name): string
    {
        return self::tryFrom($name)?->label() ?? Str::headline($name);
    }

    public static function isBuiltIn(string $name): bool
    {
        return self::tryFrom($name) !== null;
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
