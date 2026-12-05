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

/** @extends CrudService<Semester> */
final class SemesterService extends CrudService
{
    protected const string LOG_NAME = 'academic';

    protected const string ENTITY = 'semester';

    protected const array SORTABLE = ['name', 'start_date', 'end_date', 'created_at'];

    protected const string DEFAULT_SORT = 'start_date';

    protected const array FILTERABLE = ['academic_year_id'];

    protected const array WITH = ['academicYear:id,name,is_active'];

    protected function model(): string
    {
        return Semester::class;
    }

    protected function present(Model $record): array
    {
        return [
            'id' => $record->id,
            'academic_year_id' => (string) $record->academic_year_id,
            'academic_year_name' => $record->academicYear->name,
            'name' => $record->name,
            'start_date' => $record->start_date->toDateString(),
            'end_date' => $record->end_date->toDateString(),
            'is_active' => $record->is_active,
        ];
    }

    /** Semester harus berada di dalam rentang tahun akademiknya dan tidak tumpang tindih dengan semester lain di tahun itu. */
    protected function guardSave(array $data, ?Model $record): void
    {
        $year = AcademicYear::query()->findOrFail((int) $data['academic_year_id']);

        $inside = $data['start_date'] >= $year->start_date->toDateString() && $data['end_date'] <= $year->end_date->toDateString();
        throw_unless($inside, ValidationException::withMessages(['start_date' => "Tanggal harus berada dalam rentang {$year->name}."]));

        $overlaps = Semester::query()
            ->where('academic_year_id', $year->getKey())
            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
            ->where('start_date', '<=', $data['end_date'])
            ->where('end_date', '>=', $data['start_date'])
            ->exists();
        throw_if($overlaps, ValidationException::withMessages(['start_date' => 'Rentang tanggal tumpang tindih dengan semester lain di tahun ini.']));
    }

    protected function guardDelete(Model $record): void
    {
        throw_if($record->is_active, ValidationException::withMessages(['record' => 'Semester aktif tidak dapat dihapus. Aktifkan semester lain lebih dulu.']));
    }

    /** Semester hanya dapat diaktifkan bila tahun akademiknya aktif; semester lain menjadi nonaktif. */
    public function activate(int $id, User $actor): void
    {
        $semester = $this->find($id);
        throw_unless($semester->academicYear->is_active, ValidationException::withMessages(['record' => 'Aktifkan tahun akademik terkait lebih dulu.']));

        DB::transaction(function () use ($semester, $actor): void {
            Semester::query()->whereKeyNot($semester->getKey())->update(['is_active' => false]);
            $semester->forceFill(['is_active' => true])->save();

            $this->audit->log('academic', 'semester.activated', $semester, ['new' => ['name' => $semester->name, 'year' => $semester->academicYear->name]], $actor);
        });
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function options(): array
    {
        return Semester::query()->with('academicYear:id,name')->orderByDesc('start_date')->get()
            ->map(fn (Semester $s): array => ['value' => (string) $s->id, 'label' => "{$s->name} {$s->academicYear->name}"])->values()->all();
    }
}
