import AuthLayout from '@/core/layouts/auth-layout';
import { ResetPasswordForm } from '../components/reset-password-form';

export default function ResetPassword({ token, email }: { token: string; email: string }) {
    return (
        <AuthLayout
            title="Reset Password"
            heading="Buat password baru"
            description="Gunakan password yang kuat dan hanya Anda yang mengetahuinya."
        >
            <ResetPasswordForm token={token} email={email} />
        </AuthLayout>
    );
}
