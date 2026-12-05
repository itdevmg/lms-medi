import AppLayout from '@/core/layouts/authenticated-layout';
import { ProfileForm } from '../components/profile-form';
import type { ProfileEditProps } from '../types';

export default function Edit({ profile }: ProfileEditProps) {
    return (
        <AppLayout title="Profil" breadcrumbs={[{ label: 'Profil' }]}>
            <ProfileForm profile={profile} />
        </AppLayout>
    );
}
