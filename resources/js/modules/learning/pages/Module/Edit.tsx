import AppLayout from '@/core/layouts/authenticated-layout';
import { ModuleForm } from '../../components/module-form';

interface EditProps {
    item: { id: number; course_id: number; title: string; description: string };
}

export default function Edit({ item }: EditProps) {
    return (
        <AppLayout
            title="Ubah Modul"
            breadcrumbs={[{ label: 'Learning' }, { label: 'Konten', href: `/learning/courses/${item.course_id}` }, { label: 'Ubah Modul' }]}
        >
            <ModuleForm key={item.id} courseId={item.course_id} item={item} />
        </AppLayout>
    );
}
