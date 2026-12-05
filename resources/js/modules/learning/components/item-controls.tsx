import { router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Eye, EyeOff } from 'lucide-react';
import { RowActions } from '@/core/components/table/row-actions';
import { TableActionButton } from '@/core/components/table/table-action-button';
import type { ItemType } from '../types';

interface ItemControlsProps {
    type: ItemType;
    id: number;
    label: string;
    published: boolean;
    editHref: string;
    deleteDescription: string;
}

/** Kontrol pengelola untuk modul, lesson, dan materi: naik/turun, terbit/tarik, ubah, hapus (satu komponen untuk ketiganya). */
export function ItemControls({ type, id, label, published, editHref, deleteDescription }: ItemControlsProps) {
    const base = `/learning/${type}/${id}`;
    const move = (direction: 'up' | 'down') => router.post(`${base}/move`, { direction }, { preserveScroll: true });
    const publish = () => router.post(`${base}/publish`, { published: !published }, { preserveScroll: true });

    return (
        <div className="flex items-center gap-1.5">
            <TableActionButton color="gray" tooltip={`Naikkan ${label}`} icon={<ArrowUp className="h-3.5 w-3.5" />} onClick={() => move('up')} />
            <TableActionButton color="gray" tooltip={`Turunkan ${label}`} icon={<ArrowDown className="h-3.5 w-3.5" />} onClick={() => move('down')} />
            <TableActionButton
                color={published ? 'gray' : 'green'}
                tooltip={published ? `Tarik ${label} dari publikasi` : `Terbitkan ${label}`}
                icon={published ? <EyeOff className="h-3.5 w-3.5" /> : <Eye className="h-3.5 w-3.5" />}
                onClick={publish}
            />
            <RowActions label={label} editHref={editHref} deleteHref={base} deleteDescription={deleteDescription} />
        </div>
    );
}
