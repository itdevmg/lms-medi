export interface MyAssignment {
    id: number;
    title: string;
    course_title: string;
    class_name: string;
    due_at: string | null;
    is_past_due: boolean;
    status: string;
}

export interface SubmissionVersion {
    id: number;
    version: number;
    status: string;
    status_label: string;
    submitted_at: string;
    body: string;
    url: string;
    has_file: boolean;
    original_name: string;
    size_bytes: number | null;
    grade?: { score: number; final_score: number; feedback: string; is_late: boolean } | null;
}

export interface AssignmentDetail {
    id: number;
    title: string;
    description: string;
    course_title: string;
    class_name: string;
    due_at: string | null;
    is_past_due: boolean;
    late_policy_label: string;
    late_penalty_percent: number | null;
    allow_resubmit: boolean;
    can_submit: boolean;
    blocked_reason: string | null;
    max_kb: number;
    max_score: number;
    submissions: SubmissionVersion[];
}

export interface ReviewRow extends SubmissionVersion {
    user_name: string;
    user_email: string;
}
