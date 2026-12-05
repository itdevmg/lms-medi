import { ResourceForm } from '@/core/components/form/resource-form';
import type { BranchOption, Option } from '@/types/crud';
import { ORGANIZATION_BASE } from './organization-tabs';

const ALL_BRANCHES: Option = { value: 'none', label: 'Semua cabang pada organisasi ini' };

/** Cakupan tidak diubah: hapus lalu tambahkan yang baru. */
export function UserScopeForm({ organizations, branches }: { organizations: Option[]; branches: BranchOption[] }) {
    const base = `${ORGANIZATION_BASE}/user-scopes`;

    return (
        <ResourceForm
            initial={{ user_id: '', organization_id: '', branch_id: '' }}
            fields={(d) => [
                {
                    name: 'user_id',
                    label: 'Pengguna',
                    type: 'remote',
                    remote: { url: `${ORGANIZATION_BASE}/profile-user-options`, params: { kind: 'user' } },
                },
                { name: 'organization_id', label: 'Organisasi', type: 'select', options: organizations, resets: ['branch_id'] },
                {
                    name: 'branch_id',
                    label: 'Cabang',
                    type: 'select',
                    options: [ALL_BRANCHES, ...branches.filter((b) => b.organization_id === d.organization_id)],
                    hidden: d.organization_id === '',
                },
            ]}
            action={base}
            method="post"
            backHref={base}
            submitLabel="Tambah Cakupan"
        />
    );
}
