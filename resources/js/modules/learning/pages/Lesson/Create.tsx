import AppLayout from '@/core/layouts/authenticated-layout';
import { LessonForm } from '../../components/lesson-form';

export default function Create({ module_id, course_id }: { module_id: number; course_id: number }) {
    return (
        <AppLayout
            title="Tambah Lesson"
            breadcrumbs={[{ label: 'Learning' }, { label: 'Konten', href: `/learning/courses/${course_id}` }, { label: 'Tambah Lesson' }]}
        >
            <LessonForm courseId={course_id} moduleId={module_id} />
        </AppLayout>
    );
}
