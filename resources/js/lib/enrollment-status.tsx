import { cn } from 'cn';

/** Pemetaan tampilan status enrollment: satu tempat, dipakai halaman pengelola dan halaman peserta. */
const STYLES: Record<string, string> = {
    pending: 'bg-amber-50 text-amber-700',
    active: 'bg-emerald-50 text-emerald-700',
    completed: 'bg-blue-50 text-blue-700',
    suspended: 'bg-orange-50 text-orange-700',
    dropped: 'bg-muted text-muted-foreground',
};

export function EnrollmentStatusBadge({ status, label }: { status: string; label: string }) {
    return <span className={cn('rounded-md px-1.5 py-0.5 text-[11px] font-medium', STYLES[status] ?? STYLES.dropped)}>{label}</span>;
}

/** Nama tombol aksi menurut peralihan status (dari>ke); peralihan yang tidak terdaftar tidak ditampilkan. */
export const TRANSITION_ACTIONS: Record<string, { label: string; destructive?: boolean }> = {
    'pending>active': { label: 'Setujui' },
    'pending>dropped': { label: 'Tolak', destructive: true },
    'active>completed': { label: 'Selesaikan' },
    'active>suspended': { label: 'Tangguhkan', destructive: true },
    'active>dropped': { label: 'Keluarkan', destructive: true },
    'suspended>active': { label: 'Aktifkan' },
    'suspended>dropped': { label: 'Keluarkan', destructive: true },
    'dropped>active': { label: 'Daftarkan ulang' },
};
