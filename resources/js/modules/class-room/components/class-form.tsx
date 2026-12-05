import { ResourceForm } from '@/core/components/form/resource-form';
import type { BranchOption, Option } from '@/types/crud';
import { CLASS_ROOM_BASE } from './class-room-tabs';
import type { ClassRoom, CourseOption } from '../types';

interface ClassFormProps {
    item?: ClassRoom;
    courses: CourseOption[];
    semesters: Option[];
    statuses: Option[];
    branches: BranchOption[];
}

export function ClassForm({ item, courses, semesters, statuses, branches }: ClassFormProps) {
    const base = `${CLASS_ROOM_BASE}/classes`;

    return (
        <ResourceForm
            initial={{ course_id: item?.course_id ?? '', name: item?.name ?? '', branch_id: item?.branch_id ?? '', semester_id: item?.semester_id ?? '', capacity: item?.capacity ?? '', status: item?.status ?? 'open', instructor_ids: item?.instructors ?? [] }}
            fields={(d) => {
                // Course yang sudah diarsipkan tetap tampil di class lama agar nilainya tidak kosong.
                const courseOptions = item && !courses.some((c) => c.value === item.course_id)
                    ? [...courses, { value: item.course_id, label: item.course_label, organization_id: '' }]
                    : courses;
                const selected = courseOptions.find((c) => c.value === d.course_id);
                // Cabang mengikuti organisasi course; class wajib bercabang dan memilih semester.
                const branchOptions = branches.filter((b) => b.organization_id === selected?.organization_id);

                return [
                    { name: 'course_id', label: 'Course', type: 'select', options: courseOptions, resets: ['branch_id', 'semester_id'] },
                    { name: 'name', label: 'Nama class', type: 'text', placeholder: 'mis. Kelas A' },
                    {
                        name: 'branch_id',
                        label: 'Cabang',
                        type: 'select',
                        options: branchOptions,
                        hidden: !selected,
                    },
                    { name: 'semester_id', label: 'Semester', type: 'select', options: semesters, hidden: !selected },
                    { name: 'capacity', label: 'Kapasitas (opsional)', type: 'number' },
                    { name: 'status', label: 'Status', type: 'select', options: statuses },
                    { name: 'instructor_ids', label: 'Instructor', type: 'remote-multi', remote: { url: '/admin/classes/instructor-options' } },
                ];
            }}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Class'}
        />
    );
}
