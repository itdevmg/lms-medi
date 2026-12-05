import AuthLayout from '@/core/layouts/auth-layout';
import { LoginForm } from '../components/login-form';

interface LoginProps {
    initialLockout?: number | null;
    status?: string | null;
}

const Login = ({ initialLockout = null, status = null }: LoginProps) => (
    <AuthLayout
        title="Masuk"
        heading="Selamat datang"
        description="Masuk ke akun LMS Anda untuk melanjutkan."
    >
        <LoginForm initialLockout={initialLockout} status={status} />
    </AuthLayout>
);

export default Login;
