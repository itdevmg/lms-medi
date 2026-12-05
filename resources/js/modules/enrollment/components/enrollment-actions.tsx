import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/core/components/confirm-dialog';
import { Button } from '@/core/components/ui/button';
import { TRANSITION_ACTIONS } from '@/lib/enrollment-status';
import type { EnrollmentRow } from '../types';

/** Tombol peralihan status untuk satu baris; setiap aksi meminta konfirmasi dan tercatat di riwayat server. */
export function EnrollmentActions({ row }: { row: EnrollmentRow }) {
    const [pending, setPending] = useState<{ to: string; label: string; destructive: boolean } | null>(null);

    const actions = row.next_statuses
        .map((next) => ({ to: next.value, ...TRANSITION_ACTIONS[`${row.status}>${next.value}`] }))
        .filter((a): a is { to: string; label: string; destructive?: boolean } => a.label !== undefined);

    if (actions.length === 0 && row.access_until === '') {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-end gap-1.5">
            {row.access_until !== '' && (
                <Button size="sm" variant="outline" className="h-11 px-4 md:h-7 md:px-2.5" onClick={() => router.put(`/admin/enrollments/${row.id}/extend`, { months: 12 }, { preserveScroll: true })}>
                    Perpanjang akses +12 bln
                </Button>
            )}
            {actions.map((a) => (
                <Button key={a.to} size="sm" variant="outline" className="h-11 px-4 md:h-7 md:px-2.5" onClick={() => setPending({ to: a.to, label: a.label, destructive: !!a.destructive })}>
                    {a.label}
                </Button>
            ))}
            <ConfirmDialog
                open={pending !== null}
                onOpenChange={(open) => !open && setPending(null)}
                onConfirm={() => {
                    if (pending) {
                        router.put(`/admin/enrollments/${row.id}/status`, { status: pending.to }, { preserveScroll: true });
                    }
                    setPending(null);
                }}
                title={`${pending?.label ?? ''} peserta`}
                itemName={`${row.user_name} — ${row.class_label}`}
                description="Perubahan status dicatat di riwayat. Progress dan nilai peserta tidak dihapus."
                confirmLabel={pending?.label}
                destructive={pending?.destructive}
                showPermanentWarning={false}
            />
        </div>
    );
}
