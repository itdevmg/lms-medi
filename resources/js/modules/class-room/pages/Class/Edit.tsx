import AppLayout from '@/core/layouts/authenticated-layout';
import type { BranchOption, EditProps, Option } from '@/types/crud';
import { CLASS_ROOM_BASE } from '../../components/class-room-tabs';
import { ClassForm } from '../../components/class-form';
import type { ClassRoom, CourseOption } from '../../types';

export default function Edit({ item, courses, semesters, statuses, branches }: EditProps<ClassRoom, { courses: CourseOption[]; semesters: Option[]; statuses: Option[]; branches: BranchOption[] }>) {
    return (
        <AppLayout
            title="Ubah Class"
            breadcrumbs={[
                { label: 'Classes' },
                { label: 'Class', href: `${CLASS_ROOM_BASE}/classes` },
                { label: 'Ubah' },
            ]}
        >
            <ClassForm key={item.id} item={item} courses={courses} semesters={semesters} statuses={statuses} branches={branches} />
        </AppLayout>
    );
}
