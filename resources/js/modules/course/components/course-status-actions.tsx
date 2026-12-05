import { router } from '@inertiajs/react';
import { Archive, RotateCcw, Send } from 'lucide-react';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { usePermission } from '@/core/hooks/use-permission';
import type { Course } from '../types';

interface CourseStatusActionsProps {
    baseUrl: string;
    id: number;
    status: Course['status'];
    label: string;
}

/** Aksi peralihan status yang valid untuk status saat ini (aturan peralihan ditegakkan server). */
export function CourseStatusActions({ baseUrl, id, status, label }: CourseStatusActionsProps) {
    const { can } = usePermission();

    if (!can('course.publish')) {
        return null;
    }

    const move = (action: 'publish' | 'archive' | 'restore') => router.post(`${baseUrl}/${id}/${action}`, {}, { preserveScroll: true });

    return (
        <>
            {status === 'draft' && (
                <TableActionButton color="green" tooltip={`Publikasikan ${label}`} icon={<Send className="h-3.5 w-3.5" />} onClick={() => move('publish')} />
            )}
            {status !== 'archived' && (
                <TableActionButton color="gray" tooltip={`Arsipkan ${label}`} icon={<Archive className="h-3.5 w-3.5" />} onClick={() => move('archive')} />
            )}
            {status === 'archived' && (
                <TableActionButton color="blue" tooltip={`Kembalikan ${label} ke Draft`} icon={<RotateCcw className="h-3.5 w-3.5" />} onClick={() => move('restore')} />
            )}
        </>
    );
}
