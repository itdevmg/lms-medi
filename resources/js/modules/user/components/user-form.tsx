import type { FormEventHandler } from 'react';
import { useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { Eye, EyeOff, Loader2 } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { Checkbox } from '@/core/components/ui/checkbox';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/core/components/ui/select';
import type { RoleOption, UserRow } from '../types';

interface UserFormProps {
    roles: RoleOption[];
    user?: UserRow;
}

function FieldError({ message }: { message?: string }) {
    return message ? (
        <p className="text-xs font-medium text-destructive">{message}</p>
    ) : null;
}

export function UserForm({ roles, user }: UserFormProps) {
    const [showPassword, setShowPassword] = useState(false);
    const { data, setData, post, put, processing, errors } = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        password: '',
        role: user?.role ?? '',
        is_active: user?.is_active ?? true,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (user) {
            put(`/admin/users/${user.id}`);
        } else {
            post('/admin/users');
        }
    };

    return (
        <form onSubmit={submit} className="max-w-md space-y-5" noValidate>
            <div className="space-y-2">
                <Label htmlFor="name">Nama</Label>
                <Input
                    id="name"
                    value={data.name}
                    onChange={(e) => setData('name', e.target.value)}
                    autoComplete="off"
                    aria-invalid={!!errors.name}
                    className="h-9"
                />
                <FieldError message={errors.name} />
            </div>

            <div className="space-y-2">
                <Label htmlFor="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                    autoComplete="off"
                    aria-invalid={!!errors.email}
                    className="h-9"
                />
                <FieldError message={errors.email} />
            </div>

            <div className="space-y-2">
                <Label htmlFor="password">Password</Label>
                <div className="relative">
                    <Input
                        id="password"
                        type={showPassword ? 'text' : 'password'}
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        autoComplete="new-password"
                        placeholder={user ? 'Kosongkan jika tidak diubah' : undefined}
                        aria-invalid={!!errors.password}
                        className="h-9 pr-10"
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
                        className="absolute right-1 top-1 text-muted-foreground hover:text-foreground transition-colors active:transform-none focus-visible:ring-0 focus-visible:outline-none"
                    >
                        {showPassword ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                    </Button>
                </div>
                <p className="text-xs text-muted-foreground">
                    {user
                        ? 'Mengubah password atau role akan mengeluarkan pengguna dari semua perangkat.'
                        : 'Password bersifat sementara: pengguna wajib menggantinya saat login pertama.'}
                </p>
                <FieldError message={errors.password} />
            </div>

            <div className="space-y-2">
                <Label>Role</Label>
                <Select
                    value={data.role}
                    onValueChange={(v) => setData('role', String(v ?? ''))}
                    items={roles}
                >
                    <SelectTrigger className="h-9 w-full">
                        <SelectValue placeholder="Pilih role">
                            {(val: string | null) =>
                                roles.find((r) => r.value === val)?.label ??
                                'Pilih role'
                            }
                        </SelectValue>
                    </SelectTrigger>
                    <SelectContent className="rounded-lg p-1 shadow-lg">
                        {roles.map((role) => (
                            <SelectItem
                                key={role.value}
                                value={role.value}
                                className="rounded-md text-sm"
                            >
                                {role.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <FieldError message={errors.role} />
            </div>

            <div className="flex items-center gap-2">
                <Checkbox
                    id="is_active"
                    checked={data.is_active}
                    onCheckedChange={(v) => setData('is_active', v === true)}
                />
                <Label htmlFor="is_active">Akun aktif</Label>
            </div>
            <FieldError message={errors.is_active} />
            <FieldError message={(errors as Record<string, string>).user} />

            <div className="flex items-center gap-2 pt-1">
                <Button type="submit" disabled={processing} className="h-9">
                    {processing && <Loader2 className="animate-spin" />}
                    {user ? 'Simpan Perubahan' : 'Tambah Pengguna'}
                </Button>
                <Button
                    variant="outline"
                    className="h-9"
                    render={<Link href="/admin/users" />}
                >
                    Batal
                </Button>
            </div>
        </form>
    );
}
