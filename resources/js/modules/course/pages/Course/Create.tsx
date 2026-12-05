import AppLayout from '@/core/layouts/authenticated-layout';
import type { BranchOption, Option } from '@/types/crud';
import { COURSE_BASE } from '../../components/course-tabs';
import { CourseForm } from '../../components/course-form';

export default function Create({ categories, contexts, organizations, branches }: { categories: Option[]; contexts: Option[]; organizations: Option[]; branches: BranchOption[] }) {
    return (
        <AppLayout
            title="Tambah Course"
            breadcrumbs={[
                { label: 'Courses' },
                { label: 'Course', href: `${COURSE_BASE}/courses` },
                { label: 'Tambah' },
            ]}
        >
            <CourseForm categories={categories} contexts={contexts} organizations={organizations} branches={branches} />
        </AppLayout>
    );
}
