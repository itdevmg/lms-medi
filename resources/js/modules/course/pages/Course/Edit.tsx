import AppLayout from '@/core/layouts/authenticated-layout';
import type { BranchOption, EditProps, Option } from '@/types/crud';
import { COURSE_BASE } from '../../components/course-tabs';
import { CourseForm } from '../../components/course-form';
import type { Course } from '../../types';

export default function Edit({ item, categories, contexts, organizations, branches }: EditProps<Course, { categories: Option[]; contexts: Option[]; organizations: Option[]; branches: BranchOption[] }>) {
    return (
        <AppLayout
            title="Ubah Course"
            breadcrumbs={[
                { label: 'Courses' },
                { label: 'Course', href: `${COURSE_BASE}/courses` },
                { label: 'Ubah' },
            ]}
        >
            <CourseForm key={item.id} item={item} categories={categories} contexts={contexts} organizations={organizations} branches={branches} />
        </AppLayout>
    );
}
