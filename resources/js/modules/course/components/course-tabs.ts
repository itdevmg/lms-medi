import type { TabItem } from '@/core/components/section-tabs';

export const COURSE_BASE = '/admin';

export const COURSE_TABS: TabItem[] = [
    { label: 'Course', href: `${COURSE_BASE}/courses` },
    { label: 'Kategori', href: `${COURSE_BASE}/course-categories` },
];
