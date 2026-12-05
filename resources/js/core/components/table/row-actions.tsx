import { router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { ConfirmDialog } from '@/core/components/confirm-dialog';
import { TableActionButton } from './table-action-button';

type Props = {
    editHref?: string;
    deleteHref?: string;
    /** Label nama entitas, misal "Judul Berita". */
    label: string;
    /** Keterangan konfirmasi penghapusan. */
    deleteDescription?: ReactNode;
    canEdit?: boolean;
    canDelete?: boolean;
};

export const RowActions = ({
    editHref,
    deleteHref,
    label,
    deleteDescription,
    canEdit = true,
    canDelete = true,
}: Props) => {
    const [confirming, setConfirming] = useState(false);

    const showEdit = canEdit && editHref;
    const showDelete = canDelete && deleteHref;

    if (!showEdit && !showDelete) {
        return null;
    }

    return (
        <div className="flex items-center justify-end gap-1.5">
            {showEdit && (
                <TableActionButton
                    color="indigo"
                    tooltip={`Ubah ${label}`}
                    icon={<Pencil className="h-3.5 w-3.5" />}
                    href={editHref}
                />
            )}

            {showDelete && (
                <>
                    <TableActionButton
                        color="red"
                        tooltip={`Hapus ${label}`}
                        icon={<Trash2 className="h-3.5 w-3.5" />}
                        onClick={() => setConfirming(true)}
                    />

                    <ConfirmDialog
                        open={confirming}
                        onOpenChange={setConfirming}
                        onConfirm={() => {
                            setConfirming(false);
                            if (deleteHref) {
                                router.delete(deleteHref, {
                                    preserveScroll: true,
                                });
                            }
                        }}
                        title="Konfirmasi penghapusan"
                        itemName={label}
                        description={deleteDescription}
                        confirmLabel="Ya, hapus"
                        destructive
                    />
                </>
            )}
        </div>
    );
};
