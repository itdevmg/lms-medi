import type { Option } from '@/types/crud';

export interface EnrollmentRow {
    id: number;
    user_name: string;
    user_email: string;
    class_id: string;
    class_label: string;
    branch_name: string | null;
    status: string;
    status_label: string;
    next_statuses: Option[];
    enrolled_at: string;
    access_until: string;
}

/** Kode join class yang sedang difilter (hanya dikirim kepada pengelola class itu). */
export interface JoinInfo {
    class_id: string;
    code: string | null;
}
