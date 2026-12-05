import { useEffect, useState } from 'react';

export interface RemoteOption {
    value: string;
    label: string;
}

interface State {
    options: RemoteOption[];
    hasMore: boolean;
    loading: boolean;
}

/**
 * Mencari opsi dropdown ke server (GET JSON {data, has_more}) dengan jeda ketik, sehingga daftar besar
 * tidak pernah dimuat sekaligus. `enabled` menunda pencarian sampai daftar dibuka.
 */
export function useRemoteOptions(url: string, params: Record<string, string | undefined>, enabled = true) {
    const [query, setQuery] = useState('');
    const [state, setState] = useState<State>({ options: [], hasMore: false, loading: false });
    const paramsKey = JSON.stringify(params);

    useEffect(() => {
        if (!enabled) return;

        const controller = new AbortController();
        const timer = setTimeout(async () => {
            setState((s) => ({ ...s, loading: true }));
            const search = new URLSearchParams();
            Object.entries(JSON.parse(paramsKey) as Record<string, string | undefined>).forEach(([k, v]) => v && search.set(k, v));
            if (query) search.set('q', query);

            try {
                const res = await fetch(`${url}?${search}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: controller.signal });
                if (!res.ok) throw new Error(String(res.status));
                const json = (await res.json()) as { data: RemoteOption[]; has_more: boolean };
                setState({ options: json.data, hasMore: json.has_more, loading: false });
            } catch (e) {
                if ((e as Error).name !== 'AbortError') setState((s) => ({ ...s, loading: false }));
            }
        }, query ? 250 : 0);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [url, paramsKey, query, enabled]);

    return { ...state, query, setQuery };
}
