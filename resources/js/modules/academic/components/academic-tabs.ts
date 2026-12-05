import type { TabItem } from '@/core/components/section-tabs';

export const ACADEMIC_BASE = '/admin/academic';

export const ACADEMIC_TABS: TabItem[] = [
    { label: 'Tahun Akademik', href: `${ACADEMIC_BASE}/years` },
    { label: 'Semester', href: `${ACADEMIC_BASE}/semesters` },
];
