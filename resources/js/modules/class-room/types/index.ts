import type { Option } from '@/types/crud';

export interface CourseOption extends Option {
    organization_id: string;
}

export interface ClassRoom {
    id: number;
    course_id: string;
    course_label: string;
    name: string;
    branch_id: string;
    branch_name: string | null;
    semester_id: string;
    period_label: string;
    capacity: string;
    status: string;
    status_label: string;
    instructors: Option[];
    instructor_names: string;
}
