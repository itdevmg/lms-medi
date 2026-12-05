export interface AcademicYear {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    is_active: boolean;
}

export interface Semester {
    id: number;
    academic_year_id: string;
    academic_year_name: string;
    name: string;
    start_date: string;
    end_date: string;
    is_active: boolean;
}
