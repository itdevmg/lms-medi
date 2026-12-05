import type { FormEventHandler } from 'react';
import { lazy, Suspense, useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import { Field } from '@/core/components/form/field';
import type { FieldOption } from '@/core/components/form/field';
import { SelectField } from '@/core/components/form/select-field';
import { RemoteMultiSelect } from '@/core/components/form/remote-multi-select';
import { RemoteSelect } from '@/core/components/form/remote-select';
import { Button } from '@/core/components/ui/button';
import { DatePicker } from '@/core/components/ui/date-picker';
import { Input } from '@/core/components/ui/input';
import { Textarea } from '@/core/components/ui/textarea';
import type { RemoteOption } from '@/core/hooks/use-remote-options';

/** Nilai field: teks, daftar pilihan (remote-multi; dikirim sebagai daftar id), atau berkas (file). */
export type FormValue = string | RemoteOption[] | File | null;
export type FormValues = Record<string, FormValue>;

// Editor dimuat malas: Tiptap/ProseMirror cukup besar dan hanya dibutuhkan pada form materi.
const RichTextEditor = lazy(() => import('./rich-text-editor'));

const text = (value: FormValue | undefined): string => (typeof value === 'string' ? value : '');

export interface FieldDef {
    name: string;
    label: string;
    type: 'text' | 'textarea' | 'richtext' | 'file' | 'number' | 'date' | 'datetime-local' | 'select' | 'remote' | 'remote-multi' | 'readonly';
    placeholder?: string;
    hint?: string;
    /** type=select */
    options?: FieldOption[];
    /** type=remote: endpoint pencarian dan label awal */
    remote?: { url: string; params?: Record<string, string>; selectedLabel?: string };
    /** type=readonly: teks yang ditampilkan (tidak dikirim ke server) */
    display?: string;
    /** Hanya dikirim saat membuat (mis. pemilik profil yang tidak boleh dipindah). */
    createOnly?: boolean;
    /** Nama field lain yang dikosongkan ketika field ini berubah. */
    resets?: string[];
    hidden?: boolean;
    /** type=file: atribut accept untuk dialog pemilih berkas (validasi sebenarnya di server). */
    accept?: string;
}

interface ResourceFormProps {
    initial: FormValues;
    /** Daftar tetap, atau fungsi bila field bergantung pada nilai form (mis. dropdown bertingkat). */
    fields: FieldDef[] | ((data: FormValues) => FieldDef[]);
    action: string;
    method: 'post' | 'put';
    backHref: string;
    submitLabel: string;
}

/** Form master berbasis definisi field: satu implementasi untuk semua halaman Create/Edit (DRY). */
export function ResourceForm({ initial, fields, action, method, backHref, submitLabel }: ResourceFormProps) {
    const form = useForm<FormValues>(initial);
    const { data, setData, errors, processing } = form;
    const [labels, setLabels] = useState<Record<string, string>>({});
    const resolve = (values: FormValues): FieldDef[] => (typeof fields === 'function' ? fields(values) : fields);
    const defs = resolve(data).filter((f) => !f.hidden);

    const change = (field: FieldDef, value: FormValue) => {
        setData((prev) => ({
            ...prev,
            [field.name]: value,
            ...Object.fromEntries((field.resets ?? []).map((name) => [name, ''])),
        }));
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        // Field readonly tidak dikirim; field createOnly hanya dikirim saat membuat.
        const omit = resolve(data)
            .filter((f) => f.type === 'readonly' || (f.createOnly && method === 'put'))
            .map((f) => f.name);
        form.transform((values) =>
            Object.fromEntries(
                Object.entries(values)
                    .filter(([name]) => !omit.includes(name))
                    .map(([name, value]) => [name, Array.isArray(value) ? value.map((option) => option.value) : value]),
            ),
        );
        // Berkas dikirim sebagai multipart; Inertia menyamarkan PUT menjadi POST + _method.
        const options = { forceFormData: Object.values(data).some((value) => value instanceof File) };
        if (method === 'post') {
            form.post(action, options);
        } else {
            form.put(action, options);
        }
    };

    return (
        <form onSubmit={submit} className="max-w-md space-y-5" noValidate>
            {defs.map((f) => {
                const error = (errors as Record<string, string | undefined>)[f.name] ?? (errors as Record<string, string | undefined>)[`${f.name}.0`];

                if (f.type === 'readonly') {
                    return (
                        <Field key={f.name} label={f.label} htmlFor={f.name}>
                            <Input id={f.name} value={f.display ?? ''} readOnly disabled className="h-9" />
                        </Field>
                    );
                }

                if (f.type === 'select') {
                    return (
                        <SelectField
                            key={f.name}
                            label={f.label}
                            value={text(data[f.name])}
                            onChange={(v) => change(f, v)}
                            options={f.options ?? []}
                            placeholder={f.placeholder ?? `Pilih ${f.label.toLowerCase()}`}
                            error={error}
                        />
                    );
                }

                if (f.type === 'remote' && f.remote) {
                    return (
                        <RemoteSelect
                            key={f.name}
                            label={f.label}
                            url={f.remote.url}
                            params={f.remote.params}
                            value={text(data[f.name])}
                            selectedLabel={labels[f.name] ?? f.remote.selectedLabel ?? ''}
                            onChange={(v, l) => {
                                change(f, v);
                                setLabels((prev) => ({ ...prev, [f.name]: l }));
                            }}
                            placeholder={f.placeholder ?? `Pilih ${f.label.toLowerCase()}`}
                            error={error}
                        />
                    );
                }

                if (f.type === 'remote-multi' && f.remote) {
                    return (
                        <RemoteMultiSelect
                            key={f.name}
                            label={f.label}
                            url={f.remote.url}
                            params={f.remote.params}
                            selected={Array.isArray(data[f.name]) ? (data[f.name] as RemoteOption[]) : []}
                            onChange={(selected) => change(f, selected)}
                            error={error}
                        />
                    );
                }

                if (f.type === 'textarea') {
                    return (
                        <Field key={f.name} label={f.label} htmlFor={f.name} error={error}>
                            <Textarea
                                id={f.name}
                                value={text(data[f.name])}
                                onChange={(e) => change(f, e.target.value)}
                                placeholder={f.placeholder}
                                aria-invalid={!!error}
                            />
                        </Field>
                    );
                }

                if (f.type === 'richtext') {
                    return (
                        <Field key={f.name} label={f.label} error={error}>
                            <Suspense fallback={<div className="min-h-48 rounded-lg border" />}>
                                <RichTextEditor value={text(data[f.name])} onChange={(html) => change(f, html)} invalid={!!error} />
                            </Suspense>
                        </Field>
                    );
                }

                if (f.type === 'file') {
                    return (
                        <Field key={f.name} label={f.label} htmlFor={f.name} error={error}>
                            <Input
                                id={f.name}
                                type="file"
                                accept={f.accept}
                                onChange={(e) => change(f, e.target.files?.[0] ?? null)}
                                aria-invalid={!!error}
                                className="h-9 py-1"
                            />
                            {f.hint && <p className="text-xs text-muted-foreground">{f.hint}</p>}
                        </Field>
                    );
                }

                if (f.type === 'date') {
                    return (
                        <Field key={f.name} label={f.label} error={error}>
                            <DatePicker
                                value={text(data[f.name])}
                                onChange={(v) => change(f, v)}
                                placeholder={f.placeholder ?? 'Pilih tanggal'}
                                error={!!error}
                                clearable={false}
                            />
                        </Field>
                    );
                }

                return (
                    <Field key={f.name} label={f.label} htmlFor={f.name} error={error}>
                        <Input
                            id={f.name}
                            type={f.type}
                            value={text(data[f.name])}
                            onChange={(e) => change(f, e.target.value)}
                            placeholder={f.placeholder}
                            autoComplete="off"
                            aria-invalid={!!error}
                            className="h-9"
                        />
                        {f.hint && <p className="text-xs text-muted-foreground">{f.hint}</p>}
                    </Field>
                );
            })}

            <div className="flex items-center gap-2 pt-1">
                <Button type="submit" disabled={processing} className="h-9">
                    {processing && <Loader2 className="animate-spin" />}
                    {submitLabel}
                </Button>
                <Button variant="outline" className="h-9" render={<Link href={backHref} />}>
                    Batal
                </Button>
            </div>
        </form>
    );
}
