import { ResourceForm } from '@/core/components/form/resource-form';
import type { Option } from '@/types/crud';
import { ORGANIZATION_BASE } from './organization-tabs';
import type { StudyProgram } from '../types';

export function StudyProgramForm({ item, organizations, degrees }: { item?: StudyProgram; organizations: Option[]; degrees: Option[] }) {
    const base = `${ORGANIZATION_BASE}/study-programs`;

    return (
        <ResourceForm
            initial={{ organization_id: item?.organization_id ?? '', code: item?.code ?? '', name: item?.name ?? '', degree: item?.degree ?? '' }}
            fields={[
                { name: 'organization_id', label: 'Organisasi', type: 'select', options: organizations },
                { name: 'code', label: 'Kode', type: 'text' },
                { name: 'name', label: 'Nama', type: 'text' },
                { name: 'degree', label: 'Jenjang', type: 'select', options: degrees },
            ]}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Program Studi'}
        />
    );
}
