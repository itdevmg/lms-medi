/** Nilai cookie XSRF-TOKEN yang dipasang Laravel (didekode) untuk permintaan fetch same-origin. */
function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export type JsonResult<T> = { ok: boolean; status: number; data: T | null };

/**
 * POST JSON ringan (mis. autosave jawaban) tanpa memuat ulang halaman. Kegagalan jaringan dikembalikan sebagai
 * `status: 0` agar pemanggil dapat mencoba lagi nanti, bukan melempar galat.
 */
export async function postJson<T>(url: string, body: unknown): Promise<JsonResult<T>> {
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrfToken() },
            credentials: 'same-origin',
            body: JSON.stringify(body),
        });

        return { ok: response.ok, status: response.status, data: (await response.json().catch(() => null)) as T | null };
    } catch {
        return { ok: false, status: 0, data: null };
    }
}
