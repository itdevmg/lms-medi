import AppLayout from '@/core/layouts/authenticated-layout';
import type { BranchOption, Option } from '@/types/crud';
import { CLASS_ROOM_BASE } from '../../components/class-room-tabs';
import { ClassForm } from '../../components/class-form';
import type { CourseOption } from '../../types';

export default function Create({ courses, semesters, statuses, branches }: { courses: CourseOption[]; semesters: Option[]; statuses: Option[]; branches: BranchOption[] }) {
    return (
        <AppLayout
            title="Tambah Class"
            breadcrumbs={[
                { label: 'Classes' },
                { label: 'Class', href: `${CLASS_ROOM_BASE}/classes` },
                { label: 'Tambah' },
            ]}
        >
            <ClassForm courses={courses} semesters={semesters} statuses={statuses} branches={branches} />
        </AppLayout>
    );
}
