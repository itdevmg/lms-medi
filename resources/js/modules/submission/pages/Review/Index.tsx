import type { ColumnDef } from '@tanstack/react-table';
import { Download, NotebookPen } from 'lucide-react';
import { usePermission } from '@/core/hooks/use-permission';
import { DataTable } from '@/core/components/table/data-table';
import { TableActionButton } from '@/core/components/table/table-action-button';
import type { Paginated } from '@/core/components/table/data-table-pagination';
import AppLayout from '@/core/layouts/authenticated-layout';
import { formatDateTime } from '@/lib/format';
import { SubmissionStatusBadge } from '../../components/submission-status-badge';
import type { ReviewRow } from '../../types';

export default function Index({ assignment, items }: { assignment: { id: number; title: string; class_label: string }; items: Paginated<ReviewRow> }) {
    const { can } = usePermission();
    const columns: ColumnDef<ReviewRow, unknown>[] = [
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
        { accessorKey: 'version', header: 'Versi' },
        { id: 'status', header: 'Status', cell: ({ row }) => <SubmissionStatusBadge status={row.original.status} /> },
        { id: 'submitted_at', header: 'Dikumpulkan', cell: ({ row }) => formatDateTime(row.original.submitted_at) },
        { id: 'content', header: 'Isi', cell: ({ row }) => (row.original.body ? row.original.body.slice(0, 80) : row.original.url || (row.original.has_file ? row.original.original_name : '-')) },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <div className="flex justify-end gap-1.5">
                    {row.original.has_file && <TableActionButton color="blue" tooltip="Unduh berkas" icon={<Download className="h-3.5 w-3.5" />} href={`/submissions/${row.original.id}/file`} />}
                    {can('grading.view') && <TableActionButton color="green" tooltip="Nilai pengumpulan" icon={<NotebookPen className="h-3.5 w-3.5" />} href={`/admin/submissions/${row.original.id}/grade`} />}
                </div>
            ),
        },
    ];

    return (
        <AppLayout title={`Pengumpulan ${assignment.title}`} breadcrumbs={[{ label: 'Assignments' }, { label: 'Assignment', href: '/admin/assignments' }, { label: 'Pengumpulan' }]}>
            <div className="space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">{assignment.title}</h1>
                    <p className="text-sm text-muted-foreground">{assignment.class_label} · seluruh versi pengumpulan, terbaru lebih dulu. </p>
                </div>
                <DataTable columns={columns} data={items} emptyTitle="Belum ada pengumpulan" emptyDescription="Peserta belum mengumpulkan tugas ini." />
            </div>
        </AppLayout>
    );
}
