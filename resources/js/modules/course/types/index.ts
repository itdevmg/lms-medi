export interface Course {
    id: number;
    code: string;
    title: string;
    description: string;
    objectives: string;
    category_id: string;
    category_name: string | null;
    context: string;
    context_label: string;
    status: 'draft' | 'published' | 'archived';
    status_label: string;
    has_thumbnail: boolean;
    is_template: '0' | '1';
    organization_id: string;
    organization_name: string | null;
    branch_id: string;
    branch_name: string | null;
}

export interface CourseCategory {
    id: number;
    name: string;
    slug: string;
}
