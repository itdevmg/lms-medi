import { ResourceForm } from '@/core/components/form/resource-form';
import type { BranchOption, Option } from '@/types/crud';
import { ORGANIZATION_BASE } from './organization-tabs';
import type { StudentProfile } from '../types';

export function StudentProfileForm({ item, studyPrograms, branches }: { item?: StudentProfile; studyPrograms: Option[]; branches: BranchOption[] }) {
    const base = `${ORGANIZATION_BASE}/student-profiles`;

    return (
        <ResourceForm
            initial={{ user_id: item?.user_id ?? '', nim: item?.nim ?? '', study_program_id: item?.study_program_id ?? '', branch_id: item?.branch_id ?? '', cohort_year: item?.cohort_year ?? '' }}
            fields={[
                item
                    ? { name: 'user_id', label: 'Pengguna', type: 'readonly', display: `${item.user_name} (${item.user_email})` }
                    : {
                          name: 'user_id',
                          label: 'Pengguna (role Student)',
                          type: 'remote',
                          createOnly: true,
                          remote: { url: '/admin/organization/profile-user-options', params: { kind: 'student' } },
                      },
                { name: 'nim', label: 'NIM', type: 'text' },
                { name: 'study_program_id', label: 'Program Studi', type: 'select', options: studyPrograms },
                { name: 'branch_id', label: 'Cabang', type: 'select', options: branches },
                { name: 'cohort_year', label: 'Angkatan', type: 'number', placeholder: 'mis. 2026' },
            ]}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Profil Mahasiswa'}
        />
    );
}
