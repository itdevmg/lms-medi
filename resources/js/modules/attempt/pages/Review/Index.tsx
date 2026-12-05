import type { ColumnDef } from '@tanstack/react-table';
import { router } from '@inertiajs/react';
import { Clock, NotebookPen, RotateCcw } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { usePermission } from '@/core/hooks/use-permission';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { DataTable } from '@/core/components/table/data-table';
import type { Paginated } from '@/core/components/table/data-table-pagination';
import AppLayout from '@/core/layouts/authenticated-layout';
import { formatDateTime } from '@/lib/format';
import type { ReviewRow } from '../../types';

export default function Index({ quiz, items }: { quiz: { id: number; title: string; class_label: string }; items: Paginated<ReviewRow> }) {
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
        { accessorKey: 'attempt_no', header: 'Attempt' },
        { accessorKey: 'status_label', header: 'Status', cell: ({ row }) => `${row.original.status_label}${row.original.timed_out ? ' (waktu habis)' : ''}` },
        { id: 'answered', header: 'Terjawab', cell: ({ row }) => `${row.original.answered}/${row.original.total}` },
        { id: 'started_at', header: 'Mulai', cell: ({ row }) => formatDateTime(row.original.started_at) },
        { id: 'submitted_at', header: 'Selesai', cell: ({ row }) => (row.original.submitted_at ? formatDateTime(row.original.submitted_at) : '-') },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <div className="flex flex-wrap items-center justify-end gap-1.5">
                    {can('grading.manage') && row.original.status === 'in_progress' && (
                        <Button size="sm" variant="outline" className="h-11 px-3 md:h-7 md:px-2.5" onClick={() => router.put(`/admin/attempts/${row.original.id}/extend`, { minutes: 10 }, { preserveScroll: true })}>
                            <Clock data-icon="inline-start" />
                            +10 mnt
                        </Button>
                    )}
                    {can('grading.manage') && (
                        <Button size="sm" variant="outline" className="h-11 px-3 md:h-7 md:px-2.5" onClick={() => router.post(`/admin/quizzes/${quiz.id}/extra-attempts`, { user_id: row.original.user_id }, { preserveScroll: true })}>
                            <RotateCcw data-icon="inline-start" />
                            +1 attempt
                        </Button>
                    )}
                    {can('grading.view') && row.original.status !== 'in_progress' && <TableActionButton color="green" tooltip="Periksa & nilai" icon={<NotebookPen className="h-3.5 w-3.5" />} href={`/admin/attempts/${row.original.id}`} />}
                </div>
            ),
        },
    ];

    return (
        <AppLayout title={`Attempt ${quiz.title}`} breadcrumbs={[{ label: 'Quizzes' }, { label: 'Quiz', href: '/admin/quizzes' }, { label: 'Attempt' }]}>
            <div className="space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">{quiz.title}</h1>
                    <p className="text-sm text-muted-foreground">{quiz.class_label} · seluruh attempt, terbaru lebih dulu.</p>
                </div>
                <DataTable columns={columns} data={items} emptyTitle="Belum ada attempt" emptyDescription="Belum ada peserta yang memulai quiz ini." />
            </div>
        </AppLayout>
    );
}
