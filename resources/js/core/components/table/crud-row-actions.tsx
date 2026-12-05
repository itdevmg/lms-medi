import type { ReactNode } from 'react';
import { usePermission } from '@/core/hooks/use-permission';
import { RowActions } from './row-actions';

interface CrudRowActionsProps {
    /** Awalan URL sumber daya, mis. /admin/organization/organizations */
    baseUrl: string;
    /** Awalan permission, mis. "organization" → organization.update / organization.delete */
    permission: string;
    id: number;
    label: string;
    deleteDescription?: ReactNode;
    /** Tombol tambahan sebelum Edit/Hapus (mis. Aktifkan). */
    extra?: ReactNode;
    /** false untuk entitas tanpa halaman ubah (mis. cakupan pengguna: hapus lalu tambah baru). */
    editable?: boolean;
}

/** Edit + Hapus standar untuk halaman master, mengikuti permission pengguna. */
export function CrudRowActions({ baseUrl, permission, id, label, deleteDescription, extra, editable = true }: CrudRowActionsProps) {
    const { can } = usePermission();

    return (
        <div className="flex items-center justify-end gap-1.5">
            {extra}
            <RowActions
                label={label}
                editHref={`${baseUrl}/${id}/edit`}
                deleteHref={`${baseUrl}/${id}`}
                canEdit={editable && can(`${permission}.update`)}
                canDelete={can(`${permission}.delete`)}
                deleteDescription={deleteDescription}
            />
        </div>
    );
}
