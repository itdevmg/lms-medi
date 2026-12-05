<?php

declare(strict_types=1);

namespace App\Modules\Academic\Services;

use App\Core\Crud\CrudService;
use App\Models\User;
use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** @extends CrudService<AcademicYear> */
final class AcademicYearService extends CrudService
{
    protected const string LOG_NAME = 'academic';

    protected const string ENTITY = 'academic_year';

    protected const array SORTABLE = ['name', 'start_date', 'end_date', 'created_at'];

    protected const string DEFAULT_SORT = 'start_date';

    protected function model(): string
    {
        return AcademicYear::class;
    }

    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'name' => $record->name,
            'start_date' => $record->start_date->toDateString(),
            'end_date' => $record->end_date->toDateString(),
            'is_active' => $record->is_active,
        ];
    }

    /** Rentang tidak boleh tumpang tindih dengan tahun lain, dan semester yang ada harus tetap berada di dalamnya. */
    protected function guardSave(array $data, ?Model $record): void
    {
        $overlaps = AcademicYear::query()
            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
            ->where('start_date', '<=', $data['end_date'])
            ->where('end_date', '>=', $data['start_date'])
            ->exists();
        throw_if($overlaps, ValidationException::withMessages(['start_date' => 'Rentang tanggal tumpang tindih dengan tahun akademik lain.']));

        $orphaned = $record?->semesters()
            ->where(fn ($q) => $q->where('start_date', '<', $data['start_date'])->orWhere('end_date', '>', $data['end_date']))
            ->exists();
        throw_if($orphaned, ValidationException::withMessages(['start_date' => 'Ada semester yang berada di luar rentang baru.']));
    }

    protected function guardDelete(Model $record): void
    {
        throw_if($record->is_active, ValidationException::withMessages(['record' => 'Tahun akademik aktif tidak dapat dihapus. Aktifkan tahun lain lebih dulu.']));
        throw_if($record->semesters()->exists(), ValidationException::withMessages(['record' => 'Tahun akademik masih memiliki semester.']));
    }

    /** Menjadikan satu tahun sebagai satu-satunya yang aktif; semester tahun lain ikut nonaktif. */
    public function activate(int $id, User $actor): void
    {
        $year = $this->find($id);

        DB::transaction(function () use ($year, $actor): void {
            AcademicYear::query()->whereKeyNot($year->getKey())->update(['is_active' => false]);
            Semester::query()->where('academic_year_id', '!=', $year->getKey())->update(['is_active' => false]);
            $year->forceFill(['is_active' => true])->save();

            $this->audit->log('academic', 'academic_year.activated', $year, ['new' => ['name' => $year->name]], $actor);
        });
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function options(): array
    {
        return AcademicYear::query()->orderByDesc('start_date')->get(['id', 'name'])
            ->map(fn (AcademicYear $y): array => ['value' => (string) $y->id, 'label' => $y->name])->values()->all();
    }
}
