export interface DashboardStats {
    total_users: number;
    total_courses: number;
    active_classes: number;
    pending_submissions: number;
}

export interface DashboardIndexProps {
    stats: DashboardStats;
}
