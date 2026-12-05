import { ResourceForm } from '@/core/components/form/resource-form';

interface LessonFormProps {
    courseId: number;
    moduleId?: number;
    item?: { id: number; title: string };
}

export function LessonForm({ courseId, moduleId, item }: LessonFormProps) {
    return (
        <ResourceForm
            initial={{ title: item?.title ?? '' }}
            fields={[{ name: 'title', label: 'Judul lesson', type: 'text' }]}
            action={item ? `/learning/lessons/${item.id}` : `/learning/modules/${moduleId}/lessons`}
            method={item ? 'put' : 'post'}
            backHref={`/learning/courses/${courseId}`}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Lesson'}
        />
    );
}
