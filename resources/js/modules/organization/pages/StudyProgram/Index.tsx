import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import type { IndexProps, Option } from '@/types/crud';
import { ORGANIZATION_BASE, ORGANIZATION_TABS } from '../../components/organization-tabs';
import type { StudyProgram } from '../../types';

const BASE = `${ORGANIZATION_BASE}/study-programs`;

export default function Index({ items, filters, organizations, degrees }: IndexProps<StudyProgram, { organizations: Option[]; degrees: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<StudyProgram, unknown>[] = [
        { accessorKey: 'code', header: 'Kode', enableSorting: true },
        { accessorKey: 'name', header: 'Nama', enableSorting: true },
        { accessorKey: 'degree_label', id: 'degree', header: 'Jenjang', enableSorting: true },
        { accessorKey: 'organization_name', header: 'Organisasi' },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="organization"
                    id={row.original.id}
                    label={row.original.name}
                    deleteDescription="Program studi yang masih dipakai profil mahasiswa tidak dapat dihapus."
                />
            ),
        },
    ];

    const tableFilters = [
        { key: 'degree', label: 'Jenjang', allLabel: 'Semua jenjang', options: degrees, width: 'w-44' },
        { key: 'organization_id', label: 'Organisasi', allLabel: 'Semua organisasi', options: organizations, width: 'w-44' },
    ];

    return (
        <ResourceIndex
            moduleLabel="Organization"
            title="Program Studi"
            description="Program studi milik organisasi; dasar rombongan mahasiswa dan paket matkul."
            tabs={ORGANIZATION_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Program Studi"
            canCreate={can('organization.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={tableFilters}
            emptyTitle="Belum ada program studi"
            emptyDescription="Tambahkan program studi untuk organisasi."
        />
    );
}
