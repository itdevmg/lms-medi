export interface AuthItem {
    id: number;
    created_at: string;
    updated_at: string;
}

export interface AuthIndexProps {
    items: {
        data: AuthItem[];
    };
}
