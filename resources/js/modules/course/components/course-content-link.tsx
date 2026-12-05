import { BookOpen } from 'lucide-react';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { usePermission } from '@/core/hooks/use-permission';

/** Pintasan ke kerangka konten course (modul, lesson, materi); hak sebenarnya diperiksa server. */
export function CourseContentLink({ id, label }: { id: number; label: string }) {
    const { can } = usePermission();

    if (!can('learning.view')) {
        return null;
    }

    return <TableActionButton color="indigo" tooltip={`Konten ${label}`} icon={<BookOpen className="h-3.5 w-3.5" />} href={`/learning/courses/${id}`} />;
}
