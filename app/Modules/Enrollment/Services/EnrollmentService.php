<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Services;

use App\Core\Scope\ScopeGuard;
use App\Models\User;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\ClassRoom\Enums\ClassStatus;
use App\Modules\ClassRoom\Models\ClassRoom;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Perintah (command) enrollment: mendaftarkan peserta, bergabung lewat kode, dan mengubah status. Setiap mutasi
 * berjalan dalam transaksi, tercatat di riwayat status + audit, dan tidak pernah menghapus data.
 */
final class EnrollmentService
{
    public function __construct(
        private readonly ActivityLogger $audit,
        private readonly ScopeGuard $scopeGuard,
        private readonly ParticipantEligibility $eligibility,
    ) {}

    /**
     * Mendaftarkan peserta (langsung aktif). Peserta yang sudah terdaftar dilewati; yang pernah keluar diaktifkan kembali.
     *
     * @param  list<int>  $userIds
     * @return array{enrolled: int, skipped: int}
     */
    public function enroll(ClassRoom $class, array $userIds, User $actor): array
    {
        $this->scopeGuard->check($class->organization_id, $class->branch_id, 'class_id');
        $this->assertOpen($class, 'class_id');

        $userIds = array_values(array_unique($userIds));
        $eligible = $this->eligibility->query($class)->whereIn('users.id', $userIds)->pluck('users.id')->all();
        throw_if(
            count($eligible) !== count($userIds),
            ValidationException::withMessages(['user_ids' => 'Sebagian pengguna bukan peserta yang memenuhi syarat untuk class ini (peran atau cabang tidak sesuai).']),
        );

        return DB::transaction(function () use ($class, $userIds, $actor): array {
            $locked = ClassRoom::query()->whereKey($class->getKey())->lockForUpdate()->firstOrFail();
            $existing = Enrollment::query()->where('class_id', $class->getKey())->whereIn('user_id', $userIds)->get()->keyBy('user_id');

            $toAdd = array_values(array_filter($userIds, fn (int $id): bool => ! isset($existing[$id]) || $existing[$id]->status === EnrollmentStatus::Dropped));
            $this->assertCapacity($locked, count($toAdd), 'user_ids');

            foreach ($toAdd as $userId) {
                $enrollment = $existing[$userId] ?? null;
                $enrollment === null
                    ? $this->create($locked, $userId, EnrollmentStatus::Active, $actor)
                    : $this->transition($enrollment, EnrollmentStatus::Active, $actor, null);
            }

            return ['enrolled' => count($toAdd), 'skipped' => count($userIds) - count($toAdd)];
        });
    }

    public function changeStatus(Enrollment $enrollment, EnrollmentStatus $to, User $actor, ?string $reason): void
    {
        $class = $enrollment->classRoom;
        $this->scopeGuard->check($class->organization_id, $class->branch_id, 'status');
        throw_unless(
            $enrollment->status->canTransitionTo($to),
            ValidationException::withMessages(['status' => "Status {$enrollment->status->label()} tidak dapat diubah menjadi {$to->label()}."]),
        );

        DB::transaction(function () use ($enrollment, $to, $actor, $reason, $class): void {
            if ($to->occupiesSeat() && ! $enrollment->status->occupiesSeat()) {
                $locked = ClassRoom::query()->whereKey($class->getKey())->lockForUpdate()->firstOrFail();
                $this->assertCapacity($locked, 1, 'status');
            }
            $this->transition($enrollment, $to, $actor, $reason);
        });
    }

    private function create(ClassRoom $class, int $userId, EnrollmentStatus $status, ?User $actor): Enrollment
    {
        $enrollment = new Enrollment;
        $enrollment->forceFill([
            'user_id' => $userId,
            'class_id' => $class->getKey(),
            // Organisasi/cabang diturunkan dari class, bukan dari input.
            'organization_id' => $class->organization_id,
            'branch_id' => $class->branch_id,
            'status' => $status,
            'enrolled_at' => $status === EnrollmentStatus::Active ? now() : null,
            'access_expires_at' => $this->initialExpiry(),
            'enrolled_by' => $actor?->getKey(),
        ])->save();

        $this->record($enrollment, null, $status, $actor, null);

        return $enrollment;
    }

    /** Perpanjang akses satu peserta: dihitung dari yang lebih akhir antara sekarang dan batas saat ini. Tercatat di audit. */
    public function extendAccess(Enrollment $enrollment, int $months, User $actor): void
    {
        $this->scopeGuard->check($enrollment->classRoom->organization_id, $enrollment->classRoom->branch_id, 'status');
        $old = $enrollment->access_expires_at;
        $base = $old !== null && $old->isFuture() ? $old : now();
        $new = $base->copy()->addMonths($months);

        $enrollment->forceFill(['access_expires_at' => $new])->save();
        $this->audit->log('enrollment', 'enrollment.access_extended', $enrollment, ['user_id' => $enrollment->user_id, 'class_id' => $enrollment->class_id, 'old' => $old?->toDateTimeString(), 'new' => $new->toDateTimeString()], $actor);
    }

    /** Batas akses awal mahasiswa: `learning.access_months` sejak mendaftar. */
    private function initialExpiry(): CarbonInterface
    {
        return now()->addMonths((int) config('learning.access_months', 12));
    }

    private function transition(Enrollment $enrollment, EnrollmentStatus $to, User $actor, ?string $reason): void
    {
        $from = $enrollment->status;
        $enrollment->forceFill([
            'status' => $to,
            'enrolled_at' => $to === EnrollmentStatus::Active ? ($enrollment->enrolled_at ?? now()) : $enrollment->enrolled_at,
            'completed_at' => $to === EnrollmentStatus::Completed ? now() : $enrollment->completed_at,
        ])->save();

        $this->record($enrollment, $from, $to, $actor, $reason);
    }

    private function record(Enrollment $enrollment, ?EnrollmentStatus $from, EnrollmentStatus $to, ?User $actor, ?string $reason): void
    {
        $enrollment->histories()->create(['from_status' => $from, 'to_status' => $to, 'changed_by' => $actor?->getKey(), 'reason' => $reason]);

        $this->audit->log(
            'enrollment',
            $from === null ? 'enrollment.created' : 'enrollment.status_changed',
            $enrollment,
            ['user_id' => $enrollment->user_id, 'class_id' => $enrollment->class_id, 'from' => $from?->value, 'to' => $to->value, 'reason' => $reason],
            $actor,
        );
    }

    private function assertOpen(ClassRoom $class, string $field): void
    {
        throw_if(
            $class->status !== ClassStatus::Open,
            ValidationException::withMessages([$field => 'Class sudah ditutup untuk pendaftaran.']),
        );
    }

    private function assertCapacity(ClassRoom $class, int $adding, string $field): void
    {
        if ($class->capacity === null || $adding === 0) {
            return;
        }

        $taken = Enrollment::query()->where('class_id', $class->getKey())->whereIn('status', EnrollmentStatus::seatStatuses())->count();
        throw_if(
            $taken + $adding > $class->capacity,
            ValidationException::withMessages([$field => "Kapasitas class tidak mencukupi (terisi {$taken} dari {$class->capacity})."]),
        );
    }
}
