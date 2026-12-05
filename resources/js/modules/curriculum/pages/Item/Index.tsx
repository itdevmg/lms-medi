import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import type { IndexProps, Option } from '@/types/crud';
import type { CurriculumItem } from '../../types';

const BASE = '/admin/curriculum';

export default function Index({ items, filters, programs, semesters }: IndexProps<CurriculumItem, { programs: Option[]; semesters: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<CurriculumItem, unknown>[] = [
        { accessorKey: 'program_label', header: 'Program studi' },
        { accessorKey: 'semester_label', header: 'Semester' },
        { accessorKey: 'course_label', header: 'Matkul' },
        { id: 'actions', header: '', cell: ({ row }) => <CrudRowActions baseUrl={BASE} permission="curriculum" id={row.original.id} label={row.original.course_label} editable={false} deleteDescription="Matkul dikeluarkan dari paket. Class dan pendaftaran yang sudah dibuat tidak ikut terhapus." /> },
    ];

    return (
        <ResourceIndex
            moduleLabel="Paket Matkul"
            title="Paket Matkul"
            description="Matkul yang diikuti setiap program studi pada tiap semester. Ditetapkan admin pusat; dipakai saat daftar ulang rombongan."
            createHref={`${BASE}/create`}
            createLabel="Tambah matkul"
            canCreate={can('curriculum.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={[
                { key: 'study_program_id', label: 'Program studi', allLabel: 'Semua program', options: programs, width: 'w-56' },
                { key: 'semester_id', label: 'Semester', allLabel: 'Semua semester', options: semesters, width: 'w-56' },
            ]}
            emptyTitle="Belum ada paket"
            emptyDescription="Tambahkan matkul untuk program studi dan semester."
        />
    );
}
