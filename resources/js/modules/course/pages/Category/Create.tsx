import AppLayout from '@/core/layouts/authenticated-layout';
import { COURSE_BASE } from '../../components/course-tabs';
import { CategoryForm } from '../../components/course-category-form';

export default function Create() {
    return (
        <AppLayout
            title="Tambah Kategori"
            breadcrumbs={[
                { label: 'Courses' },
                { label: 'Kategori Course', href: `${COURSE_BASE}/course-categories` },
                { label: 'Tambah' },
            ]}
        >
            <CategoryForm />
        </AppLayout>
    );
}
