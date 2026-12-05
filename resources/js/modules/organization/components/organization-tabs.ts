import type { TabItem } from '@/core/components/section-tabs';

export const ORGANIZATION_BASE = '/admin/organization';

export const ORGANIZATION_TABS: TabItem[] = [
    { label: 'Organisasi', href: `${ORGANIZATION_BASE}/organizations` },
    { label: 'Program Studi', href: `${ORGANIZATION_BASE}/study-programs` },
    { label: 'Profil Mahasiswa', href: `${ORGANIZATION_BASE}/student-profiles` },
    { label: 'Profil Dosen', href: `${ORGANIZATION_BASE}/instructor-profiles` },
    { label: 'Cabang', href: `${ORGANIZATION_BASE}/branches` },
    { label: 'Cakupan Pengguna', href: `${ORGANIZATION_BASE}/user-scopes`, permission: 'organization.scope' },
];
