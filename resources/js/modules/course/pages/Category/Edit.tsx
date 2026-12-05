import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps } from '@/types/crud';
import { COURSE_BASE } from '../../components/course-tabs';
import { CategoryForm } from '../../components/course-category-form';
import type { CourseCategory } from '../../types';

export default function Edit({ item }: EditProps<CourseCategory>) {
    return (
        <AppLayout
            title="Ubah Kategori"
            breadcrumbs={[
                { label: 'Courses' },
                { label: 'Kategori Course', href: `${COURSE_BASE}/course-categories` },
                { label: 'Ubah' },
            ]}
        >
            <CategoryForm key={item.id} item={item} />
        </AppLayout>
    );
}
