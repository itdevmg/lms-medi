import { router } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { usePermission } from '@/core/hooks/use-permission';

interface ActivateButtonProps {
    url: string;
    active: boolean;
    label: string;
}

/** Tombol "Aktifkan" pada baris periode akademik; hanya untuk pemegang academic.update dan baris yang belum aktif. */
export function ActivateButton({ url, active, label }: ActivateButtonProps) {
    const { can } = usePermission();

    if (active || !can('academic.update')) {
        return null;
    }

    return (
        <TableActionButton
            color="green"
            tooltip={`Aktifkan ${label}`}
            icon={<CheckCircle2 className="h-3.5 w-3.5" />}
            onClick={() => router.post(url, {}, { preserveScroll: true })}
        />
    );
}
