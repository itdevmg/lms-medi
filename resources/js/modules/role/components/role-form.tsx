import type { FormEventHandler } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { Loader2, Lock } from 'lucide-react';
import { Alert, AlertDescription } from '@/core/components/ui/alert';
import { Button } from '@/core/components/ui/button';
import { Checkbox } from '@/core/components/ui/checkbox';
import { Input } from '@/core/components/ui/input';
import { Label } from '@/core/components/ui/label';
import type { PermissionGroup, RoleDetail } from '../types';

interface RoleFormProps {
    catalog: PermissionGroup[];
    role?: RoleDetail;
}

export function RoleForm({ catalog, role }: RoleFormProps) {
    const isEdit = !!role;
    const isLocked = role?.is_locked ?? false;
    const allNames = catalog.flatMap((g) => g.permissions.map((p) => p.name));

    const { data, setData, post, put, processing, errors } = useForm({
        name: role?.name ?? '',
        permissions: isLocked ? allNames : (role?.permissions ?? []),
    });

    const toggle = (names: string[], checked: boolean) => {
        const rest = data.permissions.filter((p) => !names.includes(p));
        setData('permissions', checked ? [...rest, ...names] : rest);
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        if (role) {
            put(`/admin/roles/${role.id}`);
        } else {
            post('/admin/roles');
        }
    };

    return (
        <form onSubmit={submit} className="space-y-6">
            <div className="max-w-md space-y-2">
                <Label htmlFor="name">
                    {isEdit ? 'Nama Role' : 'Kode Role'}
                </Label>
                <Input
                    id="name"
                    value={data.name}
                    onChange={(e) => setData('name', e.target.value)}
                    placeholder="contoh: kepala_unit"
                    disabled={role?.is_builtin}
                    aria-invalid={!!errors.name}
                    className="h-9"
                />
                {role?.is_builtin ? (
                    <p className="text-xs text-muted-foreground">
                        {role.label} adalah role bawaan sistem; namanya tidak
                        dapat diubah.
                    </p>
                ) : (
                    <p className="text-xs text-muted-foreground">
                        Huruf kecil, angka, dan underscore.
                    </p>
                )}
                {errors.name && (
                    <p className="text-xs font-medium text-destructive">
                        {errors.name}
                    </p>
                )}
            </div>

            {isLocked && (
                <Alert>
                    <Lock />
                    <AlertDescription>
                        Super Admin selalu memiliki seluruh hak akses dan tidak
                        dapat dibatasi.
                    </AlertDescription>
                </Alert>
            )}

            <div className="space-y-3">
                <div className="flex items-center justify-between">
                    <h2 className="text-sm font-semibold">Hak Akses</h2>
                    <span className="text-xs text-muted-foreground">
                        {data.permissions.length} dari {allNames.length} dipilih
                    </span>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    {catalog.map((group) => {
                        const names = group.permissions.map((p) => p.name);
                        const selected = names.filter((n) =>
                            data.permissions.includes(n),
                        ).length;

                        return (
                            <fieldset
                                key={group.key}
                                disabled={isLocked}
                                className="rounded-xl border bg-card p-4"
                            >
                                <legend className="sr-only">{group.name}</legend>
                                <div className="mb-3 flex items-center justify-between gap-2 border-b pb-3">
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {group.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {group.group}
                                        </p>
                                    </div>
                                    <Label className="text-xs font-normal text-muted-foreground">
                                        Semua
                                        <Checkbox
                                            checked={selected === names.length}
                                            indeterminate={
                                                selected > 0 &&
                                                selected < names.length
                                            }
                                            disabled={isLocked}
                                            onCheckedChange={(checked) =>
                                                toggle(names, checked)
                                            }
                                        />
                                    </Label>
                                </div>
                                <div className="space-y-2.5">
                                    {group.permissions.map((perm) => (
                                        <Label
                                            key={perm.name}
                                            className="font-normal"
                                        >
                                            <Checkbox
                                                checked={data.permissions.includes(
                                                    perm.name,
                                                )}
                                                disabled={isLocked}
                                                onCheckedChange={(checked) =>
                                                    toggle([perm.name], checked)
                                                }
                                            />
                                            {perm.label}
                                        </Label>
                                    ))}
                                </div>
                            </fieldset>
                        );
                    })}
                </div>
            </div>

            <div className="flex items-center gap-2">
                <Button type="submit" disabled={processing} className="h-9">
                    {processing && <Loader2 className="animate-spin" />}
                    {isEdit ? 'Simpan Perubahan' : 'Buat Role'}
                </Button>
                <Button
                    variant="outline"
                    className="h-9"
                    render={<Link href="/admin/roles" />}
                >
                    Batal
                </Button>
            </div>
        </form>
    );
}
