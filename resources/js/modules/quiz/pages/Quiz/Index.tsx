import type { ColumnDef } from '@tanstack/react-table';
import { Users } from 'lucide-react';
import { ActiveBadge } from '@/core/components/active-badge';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { usePermission } from '@/core/hooks/use-permission';
import type { IndexProps, Option } from '@/types/crud';
import type { Quiz } from '../../types';

const BASE = '/admin/quizzes';

export default function Index({ items, filters, classes }: IndexProps<Quiz, { classes: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<Quiz, unknown>[] = [
        { accessorKey: 'title', header: 'Judul', enableSorting: true },
        { accessorKey: 'class_label', header: 'Class' },
        { id: 'questions', header: 'Soal', cell: ({ row }) => `${row.original.questions_per_attempt || row.original.question_count} dari ${row.original.question_count}` },
        { id: 'time', header: 'Waktu', cell: ({ row }) => (row.original.time_limit_min ? `${row.original.time_limit_min} menit` : 'Tanpa batas') },
        { accessorKey: 'max_attempts', header: 'Attempt' },
        { id: 'published', header: 'Terbit', cell: ({ row }) => <ActiveBadge active={row.original.is_published === '1'} /> },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="quiz"
                    id={row.original.id}
                    label={row.original.title}
                    deleteDescription="Quiz dihapus (soft delete). Riwayat attempt peserta tidak ikut terhapus."
                    extra={can('attempt.review') && (
                        <TableActionButton color="green" tooltip={`Attempt ${row.original.title}`} icon={<Users className="h-3.5 w-3.5" />} href={`${BASE}/${row.original.id}/attempts`} />
                    )}
                />
            ),
        },
    ];

    return (
        <ResourceIndex
            moduleLabel="Quizzes"
            title="Quiz"
            description="Quiz/ujian per class: soal dari bank, jadwal, batas waktu, dan batas attempt."
            createHref={`${BASE}/create`}
            createLabel="Tambah Quiz"
            canCreate={can('quiz.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={[{ key: 'class_id', label: 'Class', allLabel: 'Semua class', options: classes, width: 'w-64' }]}
            emptyTitle="Belum ada quiz"
            emptyDescription="Buat quiz untuk class yang Anda kelola."
        />
    );
}
