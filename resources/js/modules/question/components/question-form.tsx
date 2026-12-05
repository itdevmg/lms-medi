import { Link, useForm } from '@inertiajs/react';
import { Loader2, Plus, Trash2 } from 'lucide-react';
import type { FormEventHandler } from 'react';
import { DesktopOnly } from '@/core/components/desktop-only';
import { Field } from '@/core/components/form/field';
import { SelectField } from '@/core/components/form/select-field';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Textarea } from '@/core/components/ui/textarea';
import type { Option } from '@/types/crud';
import type { Question, QuestionOptionRow } from '../types';

const BASE = '/admin/questions';
const blank = (n: number): QuestionOptionRow[] => Array.from({ length: n }, () => ({ body: '', is_correct: false }));
const defaultOptions = (type: string): QuestionOptionRow[] => (type === 'multiple_choice' ? blank(4) : type === 'short_answer' ? blank(1) : []);

/** Form soal: opsi/jawaban yang diterima menyesuaikan tipe. Kunci jawaban hanya dilihat penulis (tidak pernah ke peserta). */
export function QuestionForm({ item, courses, types }: { item?: Question; courses: Option[]; types: Option[] }) {
    const form = useForm({
        course_id: item?.course_id ?? '',
        type: item?.type ?? 'multiple_choice',
        body: item?.body ?? '',
        points: item?.points ?? '1',
        tf_correct: item?.tf_correct ?? 'true',
        options: item?.options.length ? item.options : defaultOptions(item?.type ?? 'multiple_choice'),
    });
    const { data, setData, errors, processing } = form;
    const err = errors as Record<string, string | undefined>;
    const locked = item?.locked ?? false;

    const setOption = (index: number, patch: Partial<QuestionOptionRow>) =>
        setData('options', data.options.map((o, i) => (i === index ? { ...o, ...patch } : o)));
    const markCorrect = (index: number) => setData('options', data.options.map((o, i) => ({ ...o, is_correct: i === index })));

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        form.transform((values) => {
            const options = values.type === 'multiple_choice' || values.type === 'short_answer' ? values.options : [];
            // Course dan tipe hanya dikirim saat membuat (ditolak server saat mengubah).
            return item ? { body: values.body, points: values.points, tf_correct: values.tf_correct, options } : { ...values, options };
        });
        if (item) {
            form.put(`${BASE}/${item.id}`);
        } else {
            form.post(BASE);
        }
    };

    return (
        <DesktopOnly what="Penyusunan soal">
            <form onSubmit={submit} className="max-w-xl space-y-5" noValidate>
                {locked && <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">Soal ini sudah dipasang di quiz dan dikunci. Buat soal baru bila perlu perubahan.</p>}

                {item ? (
                    <Field label="Course">
                        <Input value={item.course_label} readOnly disabled className="h-9" />
                    </Field>
                ) : (
                    <>
                        <SelectField label="Course" value={data.course_id} onChange={(v) => setData('course_id', v)} options={courses} placeholder="Pilih course" error={err.course_id} />
                        <SelectField
                            label="Tipe soal"
                            value={data.type}
                            onChange={(v) => setForm(v)}
                            options={types}
                            placeholder="Pilih tipe"
                            error={err.type}
                        />
                    </>
                )}

                <Field label="Pertanyaan" htmlFor="body" error={err.body}>
                    <Textarea id="body" rows={4} value={data.body} onChange={(e) => setData('body', e.target.value)} aria-invalid={!!err.body} />
                </Field>

                <Field label="Poin" htmlFor="points" error={err.points}>
                    <Input id="points" type="number" value={data.points} onChange={(e) => setData('points', e.target.value)} className="h-9 w-28" />
                </Field>

                {data.type === 'true_false' && (
                    <Field label="Jawaban yang benar" error={err.options}>
                        <div className="flex gap-2">
                            {[['true', 'Benar'], ['false', 'Salah']].map(([value, label]) => (
                                <Button key={value} type="button" variant={data.tf_correct === value ? 'default' : 'outline'} onClick={() => setData('tf_correct', value)}>
                                    {label}
                                </Button>
                            ))}
                        </div>
                    </Field>
                )}

                {(data.type === 'multiple_choice' || data.type === 'short_answer') && (
                    <Field label={data.type === 'multiple_choice' ? 'Opsi (pilih satu jawaban benar)' : 'Jawaban yang diterima (tidak peka huruf besar/kecil)'} error={err.options}>
                        <div className="space-y-2">
                            {data.options.map((option, index) => (
                                <div key={index} className="flex items-center gap-2">
                                    {data.type === 'multiple_choice' && (
                                        <input type="radio" name="correct" checked={option.is_correct} onChange={() => markCorrect(index)} aria-label={`Opsi ${index + 1} benar`} className="size-4" />
                                    )}
                                    <Input value={option.body} onChange={(e) => setOption(index, { body: e.target.value })} placeholder={`Opsi ${index + 1}`} className="h-9" />
                                    <Button type="button" variant="ghost" size="icon" aria-label="Hapus opsi" onClick={() => setData('options', data.options.filter((_, i) => i !== index))}>
                                        <Trash2 />
                                    </Button>
                                </div>
                            ))}
                            <Button type="button" variant="outline" size="sm" onClick={() => setData('options', [...data.options, { body: '', is_correct: false }])} disabled={data.options.length >= (data.type === 'multiple_choice' ? 6 : 5)}>
                                <Plus data-icon="inline-start" />
                                Tambah
                            </Button>
                        </div>
                    </Field>
                )}

                {data.type === 'essay' && <p className="text-sm text-muted-foreground">Esai dinilai manual oleh pengajar.</p>}

                <div className="flex items-center gap-2 pt-1">
                    <Button type="submit" disabled={processing || locked} className="h-9">
                        {processing && <Loader2 className="animate-spin" />}
                        {item ? 'Simpan Perubahan' : 'Tambah Soal'}
                    </Button>
                    <Button variant="outline" className="h-9" render={<Link href={BASE} />}>
                        Batal
                    </Button>
                </div>
            </form>
        </DesktopOnly>
    );

    function setForm(type: string) {
        setData((prev) => ({ ...prev, type, options: defaultOptions(type), tf_correct: 'true' }));
    }
}
