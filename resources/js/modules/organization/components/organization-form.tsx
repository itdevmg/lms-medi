import { ResourceForm } from '@/core/components/form/resource-form';
import { ORGANIZATION_BASE } from './organization-tabs';
import type { Organization } from '../types';

export function OrganizationForm({ item }: { item?: Organization }) {
    const base = `${ORGANIZATION_BASE}/organizations`;

    return (
        <ResourceForm
            initial={{ code: item?.code ?? '', name: item?.name ?? '' }}
            fields={[
                { name: 'code', label: 'Kode', type: 'text', placeholder: 'mis. UNI' },
                { name: 'name', label: 'Nama', type: 'text' },
            ]}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Organisasi'}
        />
    );
}
