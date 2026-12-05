import type { FormEventHandler } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { Alert, AlertDescription } from '@/core/components/ui/alert';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';

export function ForgotPasswordForm({ status }: { status?: string | null }) {
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post('/forgot-password');
    };

    return (
        <form onSubmit={submit} className="space-y-5" noValidate>
            {status && (
                <Alert>
                    <AlertDescription>{status}</AlertDescription>
                </Alert>
            )}

            <div className="space-y-2">
                <Label htmlFor="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                    autoComplete="email"
                    autoFocus
                    aria-invalid={!!errors.email}
                    className="h-10"
                />
                {errors.email && (
                    <p className="text-xs font-medium text-destructive">
                        {errors.email}
                    </p>
                )}
            </div>

            <Button type="submit" size="lg" disabled={processing} className="h-10 w-full">
                {processing && <Loader2 className="animate-spin" />}
                Kirim tautan reset
            </Button>

            <Link href="/login" className="block text-center text-sm text-muted-foreground hover:underline">
                Kembali ke halaman masuk
            </Link>
        </form>
    );
}
