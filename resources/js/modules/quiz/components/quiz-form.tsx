import { DesktopOnly } from '@/core/components/desktop-only';
import { ResourceForm } from '@/core/components/form/resource-form';
import type { Option } from '@/types/crud';
import type { Quiz } from '../types';

const BASE = '/admin/quizzes';
const YES_NO: Option[] = [{ value: '1', label: 'Ya' }, { value: '0', label: 'Tidak' }];

type ClassOption = Option & { course_id: string };
type ModuleOption = Option & { course_id: string };

export function QuizForm({ item, classes, modules }: { item?: Quiz; classes: ClassOption[]; modules: ModuleOption[] }) {
    return (
        <DesktopOnly what="Penyusunan quiz">
            <ResourceForm
                initial={{
                    class_id: item?.class_id ?? '', course_module_id: item?.course_module_id || 'none', title: item?.title ?? '', instructions: item?.instructions ?? '', time_limit_min: item?.time_limit_min ?? '',
                    max_attempts: item?.max_attempts ?? '1', passing_score: item?.passing_score ?? '70', available_from: item?.available_from ?? '', available_until: item?.available_until ?? '',
                    shuffle_questions: item?.shuffle_questions ?? '1', shuffle_options: item?.shuffle_options ?? '1', questions_per_attempt: item?.questions_per_attempt ?? '',
                    is_published: item?.is_published ?? '0', question_ids: item?.questions ?? [],
                }}
                fields={(d) => [
                    { name: 'class_id', label: 'Class', type: 'select', options: classes, createOnly: true, resets: ['question_ids'], hidden: !!item },
                    ...(item ? [{ name: 'class_readonly', label: 'Class', type: 'readonly' as const, display: item.class_label }] : []),
                    {
                        name: 'course_module_id',
                        label: 'Quiz penutup week/modul',
                        type: 'select',
                        options: [
                            { value: 'none', label: '— Quiz lepas (akhir course) —' },
                            ...modules.filter((m) => m.course_id === (classes.find((c) => c.value === String(d.class_id))?.course_id ?? classes.find((c) => c.value === item?.class_id)?.course_id)),
                        ],
                    },
                    { name: 'title', label: 'Judul', type: 'text' },
                    { name: 'instructions', label: 'Petunjuk', type: 'textarea' },
                    {
                        name: 'question_ids',
                        label: 'Soal dari bank (boleh lebih banyak dari yang ditampilkan)',
                        type: 'remote-multi',
                        remote: { url: `${BASE}/question-options`, params: { class_id: String(item?.class_id ?? d.class_id ?? '') } },
                        hidden: !item && d.class_id === '',
                    },
                    { name: 'questions_per_attempt', label: 'Jumlah soal per attempt (kosong = semua)', type: 'number' },
                    { name: 'time_limit_min', label: 'Batas waktu (menit, kosong = tanpa batas)', type: 'number' },
                    { name: 'max_attempts', label: 'Maksimum attempt', type: 'number' },
                    { name: 'passing_score', label: 'Nilai kelulusan (%)', type: 'number' },
                    { name: 'available_from', label: 'Dibuka (WITA)', type: 'datetime-local' },
                    { name: 'available_until', label: 'Ditutup (WITA)', type: 'datetime-local' },
                    { name: 'shuffle_questions', label: 'Acak urutan soal', type: 'select', options: YES_NO },
                    { name: 'shuffle_options', label: 'Acak urutan opsi', type: 'select', options: YES_NO },
                    { name: 'is_published', label: 'Terbitkan ke peserta', type: 'select', options: YES_NO },
                ]}
                action={item ? `${BASE}/${item.id}` : BASE}
                method={item ? 'put' : 'post'}
                backHref={BASE}
                submitLabel={item ? 'Simpan Perubahan' : 'Tambah Quiz'}
            />
        </DesktopOnly>
    );
}
