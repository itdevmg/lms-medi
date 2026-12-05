import { ResourceForm } from '@/core/components/form/resource-form';
import type { Option } from '@/types/crud';

const BASE = '/admin/curriculum';
type WithOrg = Option & { organization_id: string };

export function CurriculumForm({ programs, semesters, courses }: { programs: WithOrg[]; semesters: Option[]; courses: WithOrg[] }) {
    return (
        <ResourceForm
            initial={{ study_program_id: '', semester_id: '', course_id: '' }}
            fields={(d) => {
                const organization = programs.find((p) => p.value === d.study_program_id)?.organization_id;

                return [
                    { name: 'study_program_id', label: 'Program studi', type: 'select', options: programs, resets: ['course_id'] },
                    { name: 'semester_id', label: 'Semester', type: 'select', options: semesters },
                    { name: 'course_id', label: 'Course (akademik, Published)', type: 'select', options: courses.filter((c) => c.organization_id === organization), hidden: !organization },
                ];
            }}
            action={BASE}
            method="post"
            backHref={BASE}
            submitLabel="Tambah ke Paket"
        />
    );
}
