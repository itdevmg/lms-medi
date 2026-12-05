import { ResourceForm } from '@/core/components/form/resource-form';
import type { Option } from '@/types/crud';
import { ORGANIZATION_BASE } from './organization-tabs';
import type { Branch } from '../types';

export function BranchForm({ item, organizations }: { item?: Branch; organizations: Option[] }) {
    const base = `${ORGANIZATION_BASE}/branches`;

    return (
        <ResourceForm
            initial={{ organization_id: item?.organization_id ?? '', code: item?.code ?? '', name: item?.name ?? '' }}
            fields={[
                { name: 'organization_id', label: 'Organisasi', type: 'select', options: organizations },
                { name: 'code', label: 'Kode', type: 'text', placeholder: 'mis. DPS' },
                { name: 'name', label: 'Nama cabang', type: 'text' },
            ]}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Cabang'}
        />
    );
}
