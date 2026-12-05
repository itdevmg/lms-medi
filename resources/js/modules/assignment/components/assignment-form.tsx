import { ResourceForm } from '@/core/components/form/resource-form';
import type { Option } from '@/types/crud';
import type { Assignment } from '../types';

const BASE = '/admin/assignments';
const YES_NO: Option[] = [{ value: '1', label: 'Ya' }, { value: '0', label: 'Tidak' }];

type WithCourse = Option & { course_id: string };

export function AssignmentForm({ item, classes, modules, policies }: { item?: Assignment; classes: WithCourse[]; modules: WithCourse[]; policies: Option[] }) {
    return (
        <ResourceForm
            initial={{
                class_id: item?.class_id ?? '', course_module_id: item?.course_module_id || 'none', title: item?.title ?? '', description: item?.description ?? '', due_at: item?.due_at ?? '',
                max_score: item?.max_score ?? '100', late_policy: item?.late_policy ?? 'allow', late_penalty_percent: item?.late_penalty_percent ?? '',
                allow_resubmit: item?.allow_resubmit ?? '0', is_published: item?.is_published ?? '0',
            }}
            fields={(d) => [
                { name: 'class_id', label: 'Class', type: 'select', options: classes, createOnly: true, hidden: !!item },
                ...(item ? [{ name: 'class_readonly', label: 'Class', type: 'readonly' as const, display: item.class_label }] : []),
                {
                    name: 'course_module_id',
                    label: 'Ditempatkan di week/modul',
                    type: 'select',
                    options: [
                        { value: 'none', label: '— Tugas lepas (bagian Tambahan) —' },
                        ...modules.filter((m) => m.course_id === (classes.find((c) => c.value === String(d.class_id))?.course_id ?? classes.find((c) => c.value === item?.class_id)?.course_id)),
                    ],
                },
                { name: 'title', label: 'Judul', type: 'text' },
                { name: 'description', label: 'Instruksi', type: 'textarea' },
                { name: 'due_at', label: 'Tenggat (WITA)', type: 'datetime-local', hint: 'Kosongkan bila tanpa tenggat.' },
                { name: 'max_score', label: 'Nilai maksimum', type: 'number' },
                { name: 'late_policy', label: 'Jika terlambat', type: 'select', options: policies },
                { name: 'late_penalty_percent', label: 'Penalti (%)', type: 'number', hidden: d.late_policy !== 'penalty' },
                { name: 'allow_resubmit', label: 'Boleh kumpulkan ulang (versi baru)', type: 'select', options: YES_NO },
                { name: 'is_published', label: 'Terbitkan ke peserta', type: 'select', options: YES_NO },
            ]}
            action={item ? `${BASE}/${item.id}` : BASE}
            method={item ? 'put' : 'post'}
            backHref={BASE}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Assignment'}
        />
    );
}
