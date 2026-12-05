---
trigger: always_on
---

# 🛡️ Aturan Keamanan Sistem & Kepatuhan UU PDP (`lms`)

File aturan keamanan ini mengikat seluruh AI Agent saat merancang, menulis, atau memodifikasi kode di repositori `lms`.

---

## 1. Perlindungan Akses & Anti-IDOR (Insecure Direct Object Reference)
- Setiap endpoint yang mengakses data entitas (profil pengguna, submission, nilai, hasil quiz) **WAJIB** memverifikasi kepemilikan data melalui:
  - Spatie Permission & Laravel Policies (`$this->authorize('view', $model)`).
  - Scope kepemilikan & konteks: peserta hanya data miliknya/enrollment-nya (`user_id`, `enrollment`), instructor hanya class yang ditugaskan kecuali punya permission lebih luas.
  - **Scope organisasi/cabang (M2b, laporan v2.2):** `organization_id`/`branch_id` lewat global scope + Policy; akses lintas cabang hanya peran pusat dan tercatat di audit; peran melekat pada konteks.
- Dilarang mempercayai ID dari parameter request tanpa validasi server-side.
- Setiap fitur baru menyertakan **test akses negatif**: pengguna cabang/unit A membuka ID cabang/unit B → 403/404.
- Rate limit login **per akun** (bukan per IP saja; NAT cabang) dengan whitelist IP cabang.

---

## 2. Kredensial, Rahasia & Secrets Management
- **DILARANG KERAS** menulis hardcoded password, API keys, private keys, atau JWT secret di dalam file program PHP, TypeScript, atau Markdown publik.
- Seluruh kredensial wajib dibaca dari `config(...)` yang bersumber dari variabel lingkungan `.env`.
- File `.env` dilarang dihapus, ditimpa tanpa konfirmasi, atau di-commit ke Git.

---

## 3. Pencegahan Injeksi & Sanitasi Input
- Validasi seluruh input pengguna via `FormRequest` terdedikasi (`app/Modules/{Module}/Http/Requests/`).
- Dilarang membuat query SQL mentah menggunakan penggabungan string (`DB::raw("... $input ...")`). Wajib menggunakan parameter binding PDO atau Eloquent query builder.
- Sanitasi seluruh keluaran HTML/teks untuk mencegah serangan Cross-Site Scripting (XSS).

---

## 4. Keamanan Penyimpanan Berkas
- Berkas sensitif (file submission, materi pembelajaran yang dibatasi enrollment, lampiran assignment) **WAJIB** disimpan pada disk penyimpanan tertutup (*private disk*).
- Dilarang meletakkan dokumen sensitif di folder publik `public/`.
- Akses berkas wajib mengikuti permission dan enrollment, dan hanya dilayani melalui endpoint terproteksi auth atau *Temporary Signed URL* dengan masa kedaluwarsa singkat.

---

## 5. Audit Trail & UU PDP
- Seluruh tindakan penambahan, pengubahan, dan penghapusan data personal pengguna wajib direkam secara otomatis pada tabel `activity_logs`.
- Data log mencakup: `subject_id`, `subject_type`, `causer_id`, `properties` (nilai sebelum dan sesudah perubahan), dan IP address.
