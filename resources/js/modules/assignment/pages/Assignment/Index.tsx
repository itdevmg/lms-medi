import type { ColumnDef } from '@tanstack/react-table';
import { ClipboardCheck } from 'lucide-react';
import { ActiveBadge } from '@/core/components/active-badge';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { usePermission } from '@/core/hooks/use-permission';
import { formatDateTime } from '@/lib/format';
import type { IndexProps, Option } from '@/types/crud';
import type { Assignment } from '../../types';

const BASE = '/admin/assignments';

export default function Index({ items, filters, classes }: IndexProps<Assignment, { classes: Option[]; policies: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<Assignment, unknown>[] = [
        { accessorKey: 'title', header: 'Judul', enableSorting: true },
        { accessorKey: 'class_label', header: 'Class' },
        { accessorKey: 'due_at', id: 'due_at', header: 'Tenggat', enableSorting: true, cell: ({ row }) => (row.original.due_at ? formatDateTime(`${row.original.due_at}:00+08:00`) : '-') },
        { accessorKey: 'late_policy_label', header: 'Jika terlambat' },
        { id: 'published', header: 'Terbit', cell: ({ row }) => <ActiveBadge active={row.original.is_published === '1'} /> },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="assignment"
                    id={row.original.id}
                    label={row.original.title}
                    deleteDescription="Assignment dihapus (soft delete). Pengumpulan peserta tidak ikut terhapus."
                    extra={can('submission.review') && (
                        <TableActionButton color="green" tooltip={`Pengumpulan ${row.original.title}`} icon={<ClipboardCheck className="h-3.5 w-3.5" />} href={`${BASE}/${row.original.id}/submissions`} />
                    )}
                />
            ),
        },
    ];

    return (
        <ResourceIndex
            moduleLabel="Assignments"
            title="Assignment"
            description="Tugas per class: tenggat, kebijakan keterlambatan, dan penerbitan."
            createHref={`${BASE}/create`}
            createLabel="Tambah Assignment"
            canCreate={can('assignment.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={[{ key: 'class_id', label: 'Class', allLabel: 'Semua class', options: classes, width: 'w-64' }]}
            emptyTitle="Belum ada assignment"
            emptyDescription="Buat tugas untuk class yang Anda kelola."
        />
    );
}
