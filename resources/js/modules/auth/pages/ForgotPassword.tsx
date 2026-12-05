import AuthLayout from '@/core/layouts/auth-layout';
import { ForgotPasswordForm } from '../components/forgot-password-form';

export default function ForgotPassword({ status }: { status?: string | null }) {
    return (
        <AuthLayout
            title="Lupa Password"
            heading="Lupa password"
            description="Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru."
        >
            <ForgotPasswordForm status={status} />
        </AuthLayout>
    );
}
