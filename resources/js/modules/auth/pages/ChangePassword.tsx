import AuthLayout from '@/core/layouts/auth-layout';
import { ChangePasswordForm } from '../components/change-password-form';

export default function ChangePassword({ forced }: { forced: boolean }) {
    return (
        <AuthLayout
            title="Ganti Password"
            heading="Ganti password"
            description="Gunakan password yang kuat dan hanya Anda yang mengetahuinya."
        >
            <ChangePasswordForm forced={forced} />
        </AuthLayout>
    );
}
