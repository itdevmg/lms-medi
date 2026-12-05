import { ResourceForm } from '@/core/components/form/resource-form';
import type { Option } from '@/types/crud';

const BASE = '/admin/enrollments';

/** Daftarkan beberapa peserta sekaligus ke satu class; pilihan peserta mengikuti class (peran, organisasi, cabang). */
export function EnrollmentForm({ classes, classId }: { classes: Option[]; classId: string }) {
    return (
        <ResourceForm
            initial={{ class_id: classId, user_ids: [] }}
            fields={(d) => [
                { name: 'class_id', label: 'Class', type: 'select', options: classes, resets: ['user_ids'] },
                {
                    name: 'user_ids',
                    label: 'Peserta',
                    type: 'remote-multi',
                    remote: { url: `${BASE}/participant-options`, params: { class_id: typeof d.class_id === 'string' ? d.class_id : '' } },
                    hidden: d.class_id === '',
                },
            ]}
            action={BASE}
            method="post"
            backHref={BASE}
            submitLabel="Daftarkan Peserta"
        />
    );
}
