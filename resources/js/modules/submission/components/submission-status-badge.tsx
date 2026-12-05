import { cn } from 'cn';

/** Pemetaan tampilan status pengumpulan tugas (satu tempat; dipakai daftar peserta dan halaman review). */
const STYLES: Record<string, { label: string; className: string }> = {
    not_submitted: { label: 'Belum dikumpulkan', className: 'bg-amber-50 text-amber-700' },
    submitted: { label: 'Terkumpul', className: 'bg-emerald-50 text-emerald-700' },
    late: { label: 'Terlambat', className: 'bg-orange-50 text-orange-700' },
    graded: { label: 'Dinilai', className: 'bg-blue-50 text-blue-700' },
    returned_for_revision: { label: 'Perlu revisi', className: 'bg-red-50 text-red-700' },
};

export function SubmissionStatusBadge({ status }: { status: string }) {
    const style = STYLES[status] ?? STYLES.not_submitted;

    return <span className={cn('rounded-md px-1.5 py-0.5 text-[11px] font-medium', style.className)}>{style.label}</span>;
}
