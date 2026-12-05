import type { FormEventHandler } from 'react';
import { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { Eye, EyeOff, Loader2 } from 'lucide-react';
import { Alert, AlertDescription } from '@/core/components/ui/alert';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';

type Field = 'current_password' | 'password' | 'password_confirmation';

const FIELDS: { name: Field; label: string; autoComplete: string; placeholder: string }[] = [
    { name: 'current_password', label: 'Password saat ini', autoComplete: 'current-password', placeholder: 'Masukkan password' },
    { name: 'password', label: 'Password baru', autoComplete: 'new-password', placeholder: 'Masukkan password' },
    { name: 'password_confirmation', label: 'Konfirmasi password baru', autoComplete: 'new-password', placeholder: 'Masukkan password' },
];

export function ChangePasswordForm({ forced }: { forced: boolean }) {
    const [visible, setVisible] = useState<Record<Field, boolean>>({
        current_password: false,
        password: false,
        password_confirmation: false,
    });
    const { data, setData, put, processing, errors, reset } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put('/password/change', { onError: () => reset() });
    };

    return (
        <form onSubmit={submit} className="space-y-3" noValidate>
            {forced && (
                <Alert>
                    <AlertDescription>
                        Password Anda masih bersifat sementara. Buat password
                        baru untuk melanjutkan.
                    </AlertDescription>
                </Alert>
            )}

            {FIELDS.map((field, i) => (
                <div key={field.name} className="space-y-1.5">
                    <Label htmlFor={field.name}>{field.label}</Label>
                    <div className="relative">
                        <Input
                            id={field.name}
                            type={visible[field.name] ? 'text' : 'password'}
                            placeholder={field.placeholder}
                            value={data[field.name]}
                            onChange={(e) => setData(field.name, e.target.value)}
                            autoComplete={field.autoComplete}
                            autoFocus={i === 0}
                            aria-invalid={!!errors[field.name]}
                            className="h-9 pr-10"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            tabIndex={-1}
                            onClick={() => setVisible((v) => ({ ...v, [field.name]: !v[field.name] }))}
                            aria-label={visible[field.name] ? 'Sembunyikan password' : 'Tampilkan password'}
                            className="absolute right-1.5 top-1 text-muted-foreground hover:text-foreground transition-colors active:transform-none focus-visible:ring-0 focus-visible:outline-none"
                        >
                            {visible[field.name] ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                        </Button>
                    </div>
                    {errors[field.name] && (
                        <p className="text-xs font-medium text-destructive">{errors[field.name]}</p>
                    )}
                </div>
            ))}

            <div className="flex gap-2 pt-1">
                <Button type="submit" size="lg" disabled={processing} className="h-9 flex-1">
                    {processing && <Loader2 className="animate-spin" />}
                    Simpan Password
                </Button>
                {forced && (
                    <Button
                        type="button"
                        variant="outline"
                        className="h-9"
                        onClick={() => router.post('/logout')}
                    >
                        Keluar
                    </Button>
                )}
            </div>
        </form>
    );
}
