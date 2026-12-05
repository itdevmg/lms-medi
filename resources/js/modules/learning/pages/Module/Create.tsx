import AppLayout from '@/core/layouts/authenticated-layout';
import { ModuleForm } from '../../components/module-form';

export default function Create({ course_id }: { course_id: number }) {
    return (
        <AppLayout
            title="Tambah Modul"
            breadcrumbs={[{ label: 'Learning' }, { label: 'Konten', href: `/learning/courses/${course_id}` }, { label: 'Tambah Modul' }]}
        >
            <ModuleForm courseId={course_id} />
        </AppLayout>
    );
}
