import { Loader2, Search, X } from 'lucide-react';
import { Field } from '@/core/components/form/field';
import { Button } from '@/core/components/ui/button';
import { Checkbox } from '@/core/components/ui/checkbox';
import { Input } from '@/core/components/ui/input';
import { useRemoteOptions } from '@/core/hooks/use-remote-options';
import type { RemoteOption } from '@/core/hooks/use-remote-options';

interface RemoteMultiSelectProps {
    label: string;
    url: string;
    params?: Record<string, string | undefined>;
    /** Pilihan lengkap (id + label); label disimpan di sini karena server hanya mengirim hasil pencarian. */
    selected: RemoteOption[];
    onChange: (selected: RemoteOption[]) => void;
    /** Teks saat belum bisa mencari (mis. unit belum dipilih); null = pencarian aktif. */
    disabledHint?: string | null;
    error?: string;
}

/** Memilih banyak item dari daftar besar: pencarian ke server, pilihan tampil sebagai label yang bisa dilepas. */
export function RemoteMultiSelect({ label, url, params = {}, selected, onChange, disabledHint = null, error }: RemoteMultiSelectProps) {
    const { options, hasMore, loading, query, setQuery } = useRemoteOptions(url, params, disabledHint === null);
    const chosen = new Set(selected.map((s) => s.value));

    const toggle = (option: RemoteOption, on: boolean) =>
        onChange(on ? [...selected, option] : selected.filter((s) => s.value !== option.value));

    const addAllShown = () => onChange([...selected, ...options.filter((o) => !chosen.has(o.value))]);

    return (
        <Field label={`${label} (${selected.length} dipilih)`} error={error}>
            {selected.length > 0 && (
                <ul className="flex flex-wrap gap-1.5">
                    {selected.map((s) => (
                        <li key={s.value} className="flex items-center gap-1 rounded-full bg-muted py-0.5 pr-1 pl-2.5 text-xs">
                            {s.label}
                            <button type="button" aria-label={`Lepas ${s.label}`} onClick={() => toggle(s, false)} className="rounded-full p-0.5 hover:bg-background">
                                <X className="size-3" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {disabledHint !== null ? (
                <p className="text-sm text-muted-foreground">{disabledHint}</p>
            ) : (
                <div className="rounded-lg border">
                    <div className="relative border-b p-2">
                        <Search className="pointer-events-none absolute top-4.5 left-4.5 size-4 text-muted-foreground" />
                        <Input value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Cari nama atau kode..." aria-label={`Cari ${label}`} className="h-9 pl-8" />
                    </div>
                    <ul className="max-h-56 divide-y overflow-y-auto">
                        {options.map((o) => (
                            <li key={o.value} className="px-3 py-2">
                                <label className="flex cursor-pointer items-center gap-2 text-sm">
                                    <Checkbox checked={chosen.has(o.value)} onCheckedChange={(v) => toggle(o, v === true)} />
                                    {o.label}
                                </label>
                            </li>
                        ))}
                    </ul>
                    <div className="flex items-center justify-between gap-2 border-t px-3 py-2 text-xs text-muted-foreground">
                        {loading ? (
                            <span className="flex items-center gap-2"><Loader2 className="size-3 animate-spin" /> Mencari...</span>
                        ) : options.length === 0 ? (
                            <span>Tidak ada hasil.</span>
                        ) : (
                            <span>{hasMore ? 'Menampilkan hasil teratas. Ketik untuk mempersempit.' : `${options.length} hasil`}</span>
                        )}
                        {options.length > 0 && (
                            <Button type="button" variant="ghost" size="sm" onClick={addAllShown}>Pilih semua yang tampil</Button>
                        )}
                    </div>
                </div>
            )}
        </Field>
    );
}
