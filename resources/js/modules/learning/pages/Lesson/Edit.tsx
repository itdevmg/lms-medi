import AppLayout from '@/core/layouts/authenticated-layout';
import { LessonForm } from '../../components/lesson-form';

export default function Edit({ item }: { item: { id: number; course_id: number; title: string } }) {
    return (
        <AppLayout
            title="Ubah Lesson"
            breadcrumbs={[{ label: 'Learning' }, { label: 'Konten', href: `/learning/courses/${item.course_id}` }, { label: 'Ubah Lesson' }]}
        >
            <LessonForm key={item.id} courseId={item.course_id} item={item} />
        </AppLayout>
    );
}
