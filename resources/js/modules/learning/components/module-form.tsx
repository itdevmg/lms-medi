import { ResourceForm } from '@/core/components/form/resource-form';

interface ModuleFormProps {
    courseId: number;
    item?: { id: number; title: string; description: string };
}

export function ModuleForm({ courseId, item }: ModuleFormProps) {
    return (
        <ResourceForm
            initial={{ title: item?.title ?? '', description: item?.description ?? '' }}
            fields={[
                { name: 'title', label: 'Judul modul', type: 'text' },
                { name: 'description', label: 'Deskripsi (opsional)', type: 'textarea' },
            ]}
            action={item ? `/learning/modules/${item.id}` : `/learning/courses/${courseId}/modules`}
            method={item ? 'put' : 'post'}
            backHref={`/learning/courses/${courseId}`}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Modul'}
        />
    );
}
