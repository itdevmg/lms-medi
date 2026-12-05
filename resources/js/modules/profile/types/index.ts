export interface ProfileData {
    name: string;
    email: string;
    role: string | null;
    role_label: string | null;
}

export interface ProfileEditProps {
    profile: ProfileData;
}
