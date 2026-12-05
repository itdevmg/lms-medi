export interface MyCourse {
    id: number;
    status: string;
    status_label: string;
    can_open: boolean;
    class_name: string;
    branch_name: string | null;
    course_id: number;
    course_title: string;
    course_description: string;
    class_id: number;
    locked: boolean;
    opens_on: string | null;
    progress: { done: number; total: number; percent: number } | null;
}

export interface PlayerItem {
    key: string;
    kind: 'material' | 'quiz' | 'assignment';
    id: number;
    title: string;
    type: string;
    type_label: string;
    group: string | null;
    done: boolean;
    locked: boolean;
    lock_reason: string | null;
}

export interface PlayerWeek {
    id: number;
    number: number | null;
    title: string;
    items: PlayerItem[];
    done: number;
    total: number;
}

export interface Progress {
    done: number;
    total: number;
    percent: number;
    status: string;
    new_items: number;
}

export interface PlayerCurrent {
    key: string;
    prev: string | null;
    next: string | null;
}
