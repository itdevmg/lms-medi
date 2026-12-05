<?php

declare(strict_types=1);

use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use App\Modules\Organization\Models\Branch;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\StudyProgram;
use Database\Seeders\AcademicPeriodSeeder;
use Database\Seeders\OrganizationSeeder;

it('seeds the sample organization idempotently', function (): void {
    $this->seed(OrganizationSeeder::class);
    $this->seed(OrganizationSeeder::class);

    expect(Organization::count())->toBe(1)
        ->and(Branch::count())->toBe(5)
        ->and(StudyProgram::count())->toBe(5);
});

it('seeds the sample academic period idempotently without activating it', function (): void {
    $this->seed(AcademicPeriodSeeder::class);
    $this->seed(AcademicPeriodSeeder::class);

    expect(AcademicYear::count())->toBe(1)
        ->and(Semester::count())->toBe(2)
        ->and(AcademicYear::where('is_active', true)->exists())->toBeFalse();
});
