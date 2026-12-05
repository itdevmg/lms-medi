import type { ColumnDef } from '@tanstack/react-table';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import { EnrollmentStatusBadge } from '@/lib/enrollment-status';
import { formatDate } from '@/lib/format';
import type { IndexProps, Option } from '@/types/crud';
import { EnrollmentActions } from '../components/enrollment-actions';
import type { EnrollmentRow } from '../types';

export default function Index({ items, filters, classes, statuses }: IndexProps<EnrollmentRow, { classes: Option[]; statuses: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<EnrollmentRow, unknown>[] = [
        {
            id: 'participant',
            header: 'Peserta',
            cell: ({ row }) => (
                <div>
                    <p className="font-medium">{row.original.user_name}</p>
                    <p className="text-xs text-muted-foreground">{row.original.user_email}</p>
                </div>
            ),
        },
        { accessorKey: 'class_label', header: 'Class' },
        { accessorKey: 'branch_name', header: 'Cabang', cell: ({ row }) => row.original.branch_name ?? '-' },
        { id: 'status', header: 'Status', enableSorting: true, cell: ({ row }) => <EnrollmentStatusBadge status={row.original.status} label={row.original.status_label} /> },
        { id: 'enrolled_at', header: 'Terdaftar', enableSorting: true, cell: ({ row }) => (row.original.enrolled_at ? formatDate(row.original.enrolled_at) : '-') },
        { id: 'access_until', header: 'Akses sampai', cell: ({ row }) => (row.original.access_until ? formatDate(row.original.access_until) : 'Tanpa batas') },
        { id: 'actions', header: '', cell: ({ row }) => (can('enrollment.update') ? <EnrollmentActions row={row.original} /> : null) },
    ];

    const tableFilters = [
        { key: 'class_id', label: 'Class', allLabel: 'Semua class', options: classes, width: 'w-64' },
        { key: 'status', label: 'Status', allLabel: 'Semua status', options: statuses, width: 'w-52' },
    ];

    return (
        <ResourceIndex
            moduleLabel="Enrollments"
            title="Peserta Class"
            description="Daftar peserta class dan status keikutsertaannya. Mahasiswa didaftarkan otomatis lewat daftar ulang rombongan."
            createHref={`/admin/enrollments/create${filters.class_id ? `?class_id=${filters.class_id}` : ''}`}
            createLabel="Daftarkan Peserta"
            canCreate={can('enrollment.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={tableFilters}
            emptyTitle="Belum ada peserta"
            emptyDescription="Daftarkan peserta, atau jalankan daftar ulang rombongan."
        />
    );
}
