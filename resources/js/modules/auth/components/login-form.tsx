import type { FormEventHandler } from 'react';
import { useRef, useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { Clock, Eye, EyeOff, Loader2 } from 'lucide-react';
import { Alert, AlertDescription } from '@/core/components/ui/alert';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import { useLockout } from '../hooks/use-lockout';

interface LoginFormProps {
    initialLockout?: number | null;
    status?: string | null;
}

export function LoginForm({ initialLockout = null, status = null }: LoginFormProps) {
    const [showPassword, setShowPassword] = useState(false);
    const passwordRef = useRef<HTMLInputElement>(null);
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
    });
    const { remaining, isLocked, justExpired } = useLockout(
        initialLockout,
        errors.email,
    );

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (isLocked) return;
        post('/login', {
            onFinish: () => reset('password'),
            onError: () => passwordRef.current?.focus(),
        });
    };

    // Pesan throttle ditampilkan sebagai hitung mundur, bukan teks error biasa.
    const fieldError = isLocked ? undefined : errors.email;

    return (
        <form onSubmit={submit} className="space-y-5" noValidate>
            {status && (
                <Alert>
                    <AlertDescription>{status}</AlertDescription>
                </Alert>
            )}
            {isLocked && (
                <Alert variant="destructive">
                    <Clock />
                    <AlertDescription>
                        Terlalu banyak percobaan login. Coba lagi dalam{' '}
                        {remaining} detik.
                    </AlertDescription>
                </Alert>
            )}
            {justExpired && (
                <Alert>
                    <AlertDescription>
                        Waktu tunggu selesai. Silakan coba masuk kembali.
                    </AlertDescription>
                </Alert>
            )}

            <div className="space-y-2">
                <Label htmlFor="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                    placeholder="nama@perusahaan.com"
                    autoComplete="email"
                    autoFocus
                    aria-invalid={!!fieldError}
                    className="h-10"
                />
                {fieldError && (
                    <p className="text-xs font-medium text-destructive">
                        {fieldError}
                    </p>
                )}
            </div>

            <div className="space-y-2">
                <div className="flex items-center justify-between">
                    <Label htmlFor="password">Password</Label>
                    <Link href="/forgot-password" className="text-xs text-muted-foreground hover:underline">
                        Lupa password?
                    </Link>
                </div>
                <div className="relative">
                    <Input
                        ref={passwordRef}
                        id="password"
                        type={showPassword ? 'text' : 'password'}
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        placeholder="Masukkan password"
                        autoComplete="current-password"
                        aria-invalid={!!errors.password}
                        className="h-10 pr-10"
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        tabIndex={-1}
                        onClick={() => setShowPassword((v) => !v)}
                        aria-label={
                            showPassword
                                ? 'Sembunyikan password'
                                : 'Tampilkan password'
                        }
                        className="absolute right-1.5 top-1.5 text-muted-foreground hover:text-foreground transition-colors active:transform-none focus-visible:ring-0 focus-visible:outline-none"
                    >
                        {showPassword ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                    </Button>
                </div>
                {errors.password && (
                    <p className="text-xs font-medium text-destructive">
                        {errors.password}
                    </p>
                )}
            </div>

            <Button
                type="submit"
                size="lg"
                disabled={processing || isLocked}
                className="h-10 w-full"
            >
                {processing ? (
                    <>
                        <Loader2 className="animate-spin" />
                        Memproses...
                    </>
                ) : isLocked ? (
                    <>
                        <Clock />
                        Tunggu {remaining} detik
                    </>
                ) : (
                    'Masuk'
                )}
            </Button>
        </form>
    );
}
