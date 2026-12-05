/** Tanggal YYYY-MM-DD → "12 Nov 2026" (tanpa konversi zona waktu; ini tanggal kalender, bukan waktu). */
export function formatDate(iso: string): string {
    const [y, m, d] = iso.split('-').map(Number);

    if (!y || !m || !d) {
        return iso;
    }

    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(y, m - 1, d));
}

/** Waktu ISO → "12 Nov 2026 23.59" pada zona WITA (waktu acuan sistem), apa pun zona perangkat. */
export function formatDateTime(iso: string): string {
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Makassar' }).format(new Date(iso));
}
