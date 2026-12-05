<?php

declare(strict_types=1);

namespace App\Modules\Submission\Services;

use App\Models\User;
use App\Modules\Assignment\Models\Assignment;
use App\Modules\Audit\Services\ActivityLogger;
use App\Modules\Submission\Enums\SubmissionStatus;
use App\Modules\Submission\Events\AssignmentSubmitted;
use App\Modules\Submission\Models\AssignmentSubmission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Perintah pengumpulan tugas. Waktu kirim, status terlambat, dan nomor versi ditetapkan SERVER; revisi menambah
 * versi baru dan tidak menimpa versi lama. Hak mengumpulkan (enrollment aktif, tugas terbit) diperiksa Policy di controller.
 */
final class SubmissionService
{
    public function __construct(
        private readonly ActivityLogger $audit,
    ) {}

    /**
     * @param  array{body?: string|null, url?: string|null}  $data
     */
    public function submit(Assignment $assignment, User $student, array $data, ?UploadedFile $file): AssignmentSubmission
    {
        $body = filled($data['body'] ?? null) ? trim((string) $data['body']) : null;
        $url = filled($data['url'] ?? null) ? (string) $data['url'] : null;
        throw_if($body === null && $url === null && $file === null, ValidationException::withMessages(['body' => 'Isi jawaban, tautan, atau berkas.']));
        throw_if($url !== null && parse_url($url, PHP_URL_SCHEME) !== 'https', ValidationException::withMessages(['url' => 'Tautan harus berawalan https.']));

        $submission = DB::transaction(function () use ($assignment, $student, $body, $url, $file): AssignmentSubmission {
            // Kunci baris tugas agar nomor versi dan aturan resubmit konsisten saat kirim ganda bersamaan.
            Assignment::query()->whereKey($assignment->getKey())->lockForUpdate()->firstOrFail();

            $late = $assignment->isPastDue();
            throw_if($late && ! $assignment->late_policy->acceptsLate(), ValidationException::withMessages(['body' => 'Tenggat pengumpulan sudah lewat.']));

            $latest = (int) AssignmentSubmission::query()->where('assignment_id', $assignment->getKey())->where('user_id', $student->getKey())->max('version');
            throw_if($latest > 0 && ! $assignment->allow_resubmit, ValidationException::withMessages(['body' => 'Tugas ini hanya dapat dikumpulkan satu kali.']));

            $submission = new AssignmentSubmission;
            $submission->forceFill([
                'assignment_id' => $assignment->getKey(),
                'user_id' => $student->getKey(),
                'organization_id' => $assignment->organization_id,
                'branch_id' => $assignment->branch_id,
                'version' => $latest + 1,
                'status' => $late ? SubmissionStatus::Late : SubmissionStatus::Submitted,
                'is_late' => $late,
                'submitted_at' => now(),
                'body' => $body,
                'url' => $url,
            ] + ($file === null ? [] : $this->store($file, $assignment)))->save();

            $this->audit->log('submission', 'submission.created', $submission, ['assignment_id' => $assignment->getKey(), 'version' => $submission->version, 'status' => $submission->status->value], $student);

            return $submission;
        });

        event(new AssignmentSubmitted($student->getKey(), $assignment->class_id, $assignment->getKey()));

        return $submission;
    }

    /**
     * Disk privat, nama acak; nama asli hanya metadata.
     *
     * @return array<string, mixed>
     */
    private function store(UploadedFile $file, Assignment $assignment): array
    {
        $disk = (string) config('learning.disk');
        $path = Storage::disk($disk)->putFileAs(
            "submissions/{$assignment->getKey()}",
            $file,
            Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension()),
        );

        return ['disk' => $disk, 'path' => $path, 'original_name' => $file->getClientOriginalName(), 'size_bytes' => $file->getSize()];
    }
}
