import { ResourceForm } from '@/core/components/form/resource-form';
import type { Option } from '@/types/crud';
import { ORGANIZATION_BASE } from './organization-tabs';
import type { InstructorProfile } from '../types';

export function InstructorProfileForm({ item, organizations }: { item?: InstructorProfile; organizations: Option[] }) {
    const base = `${ORGANIZATION_BASE}/instructor-profiles`;

    return (
        <ResourceForm
            initial={{ user_id: item?.user_id ?? '', employee_number: item?.employee_number ?? '', organization_id: item?.organization_id ?? '' }}
            fields={[
                item
                    ? { name: 'user_id', label: 'Pengguna', type: 'readonly', display: `${item.user_name} (${item.user_email})` }
                    : {
                          name: 'user_id',
                          label: 'Pengguna (role Instructor)',
                          type: 'remote',
                          createOnly: true,
                          remote: { url: '/admin/organization/profile-user-options', params: { kind: 'instructor' } },
                      },
                { name: 'employee_number', label: 'NIP', type: 'text' },
                { name: 'organization_id', label: 'Organisasi', type: 'select', options: organizations, hint: 'Dosen terikat ke organisasi dan dapat ditugaskan mengajar di beberapa cabang.' },
            ]}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Profil Dosen'}
        />
    );
}
