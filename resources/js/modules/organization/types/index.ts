export interface Organization {
    id: number;
    code: string;
    name: string;
}

export interface StudyProgram {
    id: number;
    organization_id: string;
    organization_name: string;
    code: string;
    name: string;
    degree: string;
    degree_label: string;
}

export interface StudentProfile {
    id: number;
    user_id: string;
    user_name: string;
    user_email: string;
    nim: string;
    study_program_id: string;
    study_program_name: string;
    cohort_year: string;
    branch_id: string;
    branch_name: string | null;
}

export interface InstructorProfile {
    id: number;
    user_id: string;
    user_name: string;
    user_email: string;
    employee_number: string;
    organization_id: string;
    organization_name: string;
}

export interface Branch {
    id: number;
    organization_id: string;
    organization_name: string;
    code: string;
    name: string;
}

export interface UserScope {
    id: number;
    user_id: string;
    user_name: string;
    user_email: string;
    organization_id: string;
    organization_name: string;
    branch_id: string;
    branch_name: string;
}
