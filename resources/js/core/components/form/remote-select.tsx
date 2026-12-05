import { useState } from 'react';
import { ChevronDown, Loader2, Search } from 'lucide-react';
import { Field } from '@/core/components/form/field';
import { Input } from '@/core/components/ui/input';
import { Popover, PopoverContent, PopoverTrigger } from '@/core/components/ui/popover';
import { useRemoteOptions } from '@/core/hooks/use-remote-options';

interface RemoteSelectProps {
    label: string;
    /** Endpoint pencarian (JSON {data, has_more}). */
    url: string;
    params?: Record<string, string | undefined>;
    value: string;
    /** Teks yang ditampilkan untuk nilai terpilih (server tidak memuat seluruh daftar). */
    selectedLabel: string;
    onChange: (value: string, label: string) => void;
    placeholder: string;
    /** Opsi tetap di paling atas untuk mengosongkan pilihan, mis. "Tanpa atasan". */
    clearOption?: { value: string; label: string };
    error?: string;
}

/** Dropdown dengan pencarian ke server: hanya hasil teratas yang dimuat, bukan seluruh data. */
export function RemoteSelect({ label, url, params = {}, value, selectedLabel, onChange, placeholder, clearOption, error }: RemoteSelectProps) {
    const [open, setOpen] = useState(false);
    const { options, hasMore, loading, query, setQuery } = useRemoteOptions(url, params, open);

    const choose = (v: string, l: string) => {
        onChange(v, l);
        setOpen(false);
        setQuery('');
    };

    return (
        <Field label={label} error={error}>
            <Popover open={open} onOpenChange={setOpen}>
                <PopoverTrigger
                    render={
                        <button
                            type="button"
                            aria-label={label}
                            aria-invalid={!!error}
                            className="flex h-9 w-full items-center justify-between rounded-lg border border-input bg-transparent px-2.5 text-sm outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 aria-invalid:border-destructive"
                        >
                            <span className={selectedLabel ? '' : 'text-muted-foreground'}>{selectedLabel || placeholder}</span>
                            <ChevronDown className="size-4 text-muted-foreground" />
                        </button>
                    }
                />
                <PopoverContent align="start" className="w-(--anchor-width) min-w-72 p-2">
                    <div className="relative mb-2">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                        <Input value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Cari nama atau kode..." autoFocus className="h-9 pl-8" />
                    </div>
                    <ul className="max-h-60 overflow-y-auto" role="listbox" aria-label={label}>
                        {clearOption && (
                            <li>
                                <button type="button" role="option" aria-selected={value === clearOption.value} onClick={() => choose(clearOption.value, clearOption.label)} className="w-full rounded-md px-2 py-1.5 text-left text-sm hover:bg-muted">
                                    {clearOption.label}
                                </button>
                            </li>
                        )}
                        {options.map((o) => (
                            <li key={o.value}>
                                <button type="button" role="option" aria-selected={value === o.value} onClick={() => choose(o.value, o.label)} className="w-full rounded-md px-2 py-1.5 text-left text-sm hover:bg-muted aria-selected:bg-muted aria-selected:font-medium">
                                    {o.label}
                                </button>
                            </li>
                        ))}
                    </ul>
                    {loading && <p className="flex items-center gap-2 px-2 py-2 text-xs text-muted-foreground"><Loader2 className="size-3 animate-spin" /> Mencari...</p>}
                    {!loading && options.length === 0 && <p className="px-2 py-2 text-xs text-muted-foreground">Tidak ada hasil.</p>}
                    {!loading && hasMore && <p className="px-2 pt-2 text-xs text-muted-foreground">Menampilkan hasil teratas. Ketik untuk mempersempit.</p>}
                </PopoverContent>
            </Popover>
        </Field>
    );
}
