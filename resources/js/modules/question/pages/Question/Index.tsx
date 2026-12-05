import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import type { IndexProps, Option } from '@/types/crud';
import type { Question } from '../../types';

const BASE = '/admin/questions';

export default function Index({ items, filters, courses, types }: IndexProps<Question, { courses: Option[]; types: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<Question, unknown>[] = [
        { accessorKey: 'body', header: 'Pertanyaan', cell: ({ row }) => <span className="line-clamp-2 max-w-md">{row.original.body}</span> },
        { accessorKey: 'type_label', header: 'Tipe', id: 'type', enableSorting: true },
        { accessorKey: 'course_label', header: 'Course' },
        { accessorKey: 'points', header: 'Poin', id: 'points', enableSorting: true },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="question"
                    id={row.original.id}
                    label="soal"
                    editable={!row.original.locked}
                    deleteDescription="Soal dihapus (soft delete). Soal yang sudah dipasang di quiz tidak dapat dihapus."
                />
            ),
        },
    ];

    return (
        <ResourceIndex
            moduleLabel="Question Bank"
            title="Bank Soal"
            description="Soal per course yang dapat dipakai ulang di banyak quiz. Soal yang sudah dipasang di quiz dikunci."
            createHref={`${BASE}/create`}
            createLabel="Tambah Soal"
            canCreate={can('question.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={[
                { key: 'course_id', label: 'Course', allLabel: 'Semua course', options: courses, width: 'w-64' },
                { key: 'type', label: 'Tipe', allLabel: 'Semua tipe', options: types, width: 'w-44' },
            ]}
            emptyTitle="Belum ada soal"
            emptyDescription="Tambahkan soal untuk course yang Anda ampu."
        />
    );
}
