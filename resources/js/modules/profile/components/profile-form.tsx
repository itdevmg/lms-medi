import type { FormEventHandler } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { KeyRound, Loader2 } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import type { ProfileData } from '../types';

export function ProfileForm({ profile }: { profile: ProfileData }) {
    const { data, setData, put, processing, errors } = useForm({
        name: profile.name,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        put('/profile', { preserveScroll: true });
    };

    return (
        <div className="max-w-md space-y-8">
            <form onSubmit={submit} className="space-y-5" noValidate>
                <div className="space-y-2">
                    <Label htmlFor="name">Nama</Label>
                    <Input
                        id="name"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        aria-invalid={!!errors.name}
                        className="h-9"
                    />
                    {errors.name && (
                        <p className="text-xs font-medium text-destructive">
                            {errors.name}
                        </p>
                    )}
                </div>

                <div className="space-y-2">
                    <Label htmlFor="email">Email</Label>
                    <Input
                        id="email"
                        value={profile.email}
                        readOnly
                        disabled
                        className="h-9"
                    />
                    <p className="text-xs text-muted-foreground">
                        Email dan role diubah oleh Super Admin.
                    </p>
                </div>

                <div className="space-y-2">
                    <Label htmlFor="role">Role</Label>
                    <Input
                        id="role"
                        value={profile.role_label ?? '-'}
                        readOnly
                        disabled
                        className="h-9"
                    />
                </div>

                <Button type="submit" disabled={processing} className="h-9">
                    {processing && <Loader2 className="animate-spin" />}
                    Simpan
                </Button>
            </form>

            <div className="space-y-2 border-t pt-6">
                <p className="text-sm font-medium">Keamanan akun</p>
                <Button
                    variant="outline"
                    className="h-9"
                    render={<Link href="/password/change" />}
                >
                    <KeyRound data-icon="inline-start" />
                    Ganti password
                </Button>
            </div>
        </div>
    );
}
