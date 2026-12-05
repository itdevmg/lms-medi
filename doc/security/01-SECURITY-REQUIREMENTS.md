# 🛡️ 01 — SECURITY-REQUIREMENTS

Persyaratan keamanan yang **WAJIB** dipatuhi seluruh modul **LMS** (Learning Management System). Prioritas bila aturan bertentangan: **Keselamatan Data > Struktur > Prinsip Desain** (lihat `AGENTS.md`).

**Dokumen terkait:** `02` threat model · `03` arsitektur · `04` checklist · `05` matriks role & permission · `06` upload & storage · `07` integritas penilaian · `08` PDP & operasional.

---

## 1. Tujuan Keamanan
- **Kerahasiaan:** data pribadi pengguna, submission, nilai, dan hasil quiz hanya dapat diakses pihak yang berhak (UU PDP).
- **Integritas:** nilai, enrollment, dan progress tidak boleh berubah tanpa jejak.
- **Ketersediaan:** riwayat pembelajaran tetap tersimpan meski periode akademik berakhir.
- **Auditabilitas:** perubahan penting (terutama **nilai** dan **permission**) tercatat di `activity_logs`.

## 2. Aturan Mutlak Keselamatan Data (Zero Unauthorized Destruction)
1. **Dilarang menghapus apa pun tanpa izin tertulis pengguna di chat.** Berlaku untuk: berkas kode, migrasi, konfigurasi, `.env`, berkas upload/storage, record database, tabel, dan database.
2. Sebelum menghapus, wajib menyebut **path/objek yang akan dihapus, alasan, dan dampaknya**, lalu menunggu konfirmasi eksplisit.
3. **Dilarang** menjalankan `migrate:fresh`, `migrate:reset`, `db:wipe`, `DROP`, `TRUNCATE`, atau `DELETE` tanpa klausul filter, kecuali ada konfirmasi tertulis.
4. Data domain memakai **Soft Delete** (`deleted_at`); penghapusan fisik hanya atas izin pengguna.
5. Konfirmasi untuk satu tindakan **tidak berlaku** untuk tindakan lain.

## 3. Aturan Data & Database
- **Database: MySQL** (XAMPP/lokal). Skema diubah **hanya lewat migration**.
- **Data awal/contoh/uji WAJIB lewat Seeder** (`database/seeders/`). **Dilarang memakai `php artisan tinker`** atau SQL manual untuk mengisi/mengubah data.
- Seeder harus **idempoten** (`updateOrCreate`/`firstOrCreate`), tidak menghapus data, dan dibungkus `DB::transaction` bila multi-tabel.
- **Database uji terpisah:** test berjalan di MySQL `lms_test` (`phpunit.xml`), bukan `lms`. `tests/TestCase.php` menolak menjalankan test pada database yang tidak berakhiran `_test` karena `RefreshDatabase` mengosongkan tabel.
- Seeder tidak boleh memuat password/secret asli; baca dari `config('seeding.*')` yang bersumber dari `.env`.
- Foreign key, unique constraint, dan index wajib untuk relasi/kolom pencarian. Mutasi multi-tabel wajib `DB::transaction()`.
- User database aplikasi memakai prinsip *least privilege* di produksi (tanpa `DROP`/`TRUNCATE`).

## 4. Autentikasi
- Hash password **Bcrypt rounds ≥ 12** (cast `hashed`).
- Rate limit login: **per akun** (email/NIM/NIP) dan per IP **dengan whitelist IP cabang**. Seluruh mahasiswa satu cabang keluar lewat IP publik yang sama (NAT) — **pembatasan per IP saja dapat memblokir satu kampus saat ujian**. *Kesenjangan saat ini:* `AuthService` masih mengunci per email+IP **dan per IP saja** (5/menit); diganti di M12 (D33).
- Pesan error login seragam (tidak membocorkan apakah email ada).
- Sesi: `HttpOnly`, `SameSite=Lax`, `Secure` di produksi; regenerasi ID saat login; semua sesi dimatikan saat password/role berubah atau akun dihapus.
- Akun nonaktif/soft-deleted **tidak dapat login**.
- Password sementara dari Super Admin → `must_change_password` (wajib ganti saat login pertama).
- Forgot/reset password: token sekali pakai, kedaluwarsa singkat, rate limit ketat.
- Produksi: `Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()`.
- **MFA (TOTP) wajib untuk semua admin** (Super Admin, Admin Pusat, Admin Cabang); dosen dianjurkan/wajib (D32/D56) — **sebelum pilot**, bukan setelah. Reset MFA tercatat di audit.
- Login dengan **email/NIM/NIP**; pesan galat seragam (tanpa enumerasi akun).

## 5. Otorisasi
- **Sumber kebenaran adalah backend** (Spatie Permission + Laravel Policy). Menyembunyikan menu/tombol di frontend bukan pengamanan.
- Setiap rute: middleware `auth` + `permission:{modul}.{aksi}`.
- Jangan pernah mempercayai role/permission/ID dari frontend.
- Hanya Super Admin yang boleh memberi/mengubah/menghapus role `super_admin`; Super Admin terakhir tidak boleh dihapus/diturunkan.
- Role bawaan tidak dapat dihapus/diubah namanya: `super_admin`, `admin_central`, `admin_branch`, `instructor`, `student` (D27, D94). **Cakupan data** melekat pada pasangan (organisasi, cabang) lewat `user_scopes`/profil; **izin per konteks** (Spatie `teams`) = M2b Tahap B (menunggu persetujuan).
- **Aturan kepemilikan (Anti-IDOR):**
  | Peran | Boleh |
  | :--- | :--- |
  | Instructor | Hanya class yang ditugaskan (kecuali punya permission lebih luas) |
  | Student | Hanya data, enrollment, submission, dan nilai miliknya |
  | Materi/file | Hanya peserta dengan enrollment `active` |
- **Isolasi multi-organisasi/cabang (✅ M2b Tahap A, D28; `app/Core/Scope`):** setiap tabel data inti membawa `organization_id` (+ `branch_id`), ditegakkan di backend lewat **global scope + Policy**; akses lintas cabang hanya peran pusat dan **setiap akses masuk audit log**; cache dan laporan memakai key yang menyertakan organisasi/cabang; wajib **test otomatis akses negatif** (pengguna cabang A membuka ID cabang B → 403/404) di CI.

## 6. Validasi Input & Keluaran
- Semua input lewat `FormRequest` di `app/Modules/{Modul}/Http/Requests/`.
- Dilarang `DB::raw()` dengan penggabungan string input; gunakan Eloquent/binding.
- Hindari mass assignment liar (`$fillable` eksplisit); `$request->safe()` untuk data tervalidasi.
- Konten rich text dari pengguna **wajib disanitasi** (allow-list tag) sebelum disimpan/ditampilkan; React meng-escape teks secara default, jangan memakai `dangerouslySetInnerHTML` tanpa sanitasi.
- Tautan eksternal pada materi: hanya `https`, tampilkan dengan `rel="noopener noreferrer"`.

## 7. Upload & Penyimpanan Berkas
- Disk **private** untuk materi, lampiran assignment, dan submission. Dilarang di `public/`.
- Validasi **tipe MIME (allow-list), ekstensi, dan ukuran maksimal**; nama berkas disimpan acak (UUID), nama asli hanya sebagai metadata.
- Akses berkas lewat endpoint ber-`auth` + cek permission/enrollment, atau *Temporary Signed URL* (≤ 15 menit).
- Metadata berkas di database; berkas di storage. Tidak menyajikan file eksekutif (`.php`, `.exe`, `.sh`, dst.).

## 8. Integritas Penilaian & Quiz
- Kalkulasi nilai, bobot, progress, dan kelulusan **hanya di Service backend**.
- Jawaban benar tidak boleh dikirim ke peserta sebelum attempt selesai (kecuali aturan quiz mengizinkan).
- Batas attempt, time limit, dan jadwal quiz divalidasi server-side (waktu server sebagai acuan).
- Perubahan nilai menyimpan nilai lama, nilai baru, pelaku, dan waktu (grade history + audit log).
- Submission dan attempt yang sudah dinilai bersifat historis: tidak ditimpa, hanya versi baru/riwayat.

## 9. Secrets
- Dilarang menaruh password/API key/secret di kode, Markdown, atau seeder. Gunakan `.env` → `config()`.
- `.env` tidak di-commit, tidak dihapus/ditimpa tanpa konfirmasi, permission `600` di server.
- `APP_DEBUG=false` di produksi.

## 10. Logging & Audit Trail
- `activity_logs` mencatat: `subject_type/id`, `causer_id`, `description`, `properties` (old/new), IP.
- Wajib dicatat: user (buat/ubah/hapus/ganti password), role & permission, enrollment, perubahan nilai, publish/unpublish course.
- Dilarang mencatat password, token, atau isi jawaban sensitif ke log.

## 11. Ketahanan & Operasional
- Pagination wajib pada daftar besar; hindari N+1 (`Model::preventLazyLoading` aktif di non-produksi).
- Backup terjadwal (`db:backup`, tidak menghapus cadangan lama tanpa izin) dan uji restore berkala; `HealthCheck` memantau scheduler, queue, dan backup.
- Header keamanan & CORS dibatasi; tanpa wildcard `*` untuk rute berkredensial.
- Error produksi tidak menampilkan trace/struktur DB.

## 12. Pengujian & Pemindaian
- Test otorisasi wajib per modul (lihat `04-SECURITY-CHECKLIST.md`).
- `composer audit` dan `npm audit` dijalankan sebelum rilis; 0 kerentanan kritis.
- `pint --test`, `phpstan`, `tsc --noEmit` lulus.

## 13. AI Agent
- Agen **dilarang** menghapus/mengosongkan apa pun tanpa izin tertulis (§2) dan **dilarang memakai tinker** (§3).
- Agen tidak memasukkan data sensitif/secret ke prompt atau layanan eksternal.

---

## Matriks Prioritas
| Persyaratan | Prioritas |
| :--- | :---: |
| Larangan hapus tanpa izin & seeder-only | **P1** |
| Anti-IDOR (kepemilikan, class, enrollment) | **P1** |
| Secrets tidak di kode | **P1** |
| File privat + validasi upload | **P1** |
| Audit perubahan nilai & permission | **P1** |
| Isolasi organisasi/cabang + test akses negatif | **P0 (sebelum pilot)** |
| Rate limit per akun (NAT) & sesi aman | **P1** |
| MFA admin | **P0 (sebelum pilot)** |
| Backup teruji + uji failover | **P0 (sebelum pilot)** |
| Pemindaian dependensi | **P2** |

## 14. Penyesuaian Laporan Kajian v2.2
Sumber: Laporan Kajian Teknis LMS v2.2 (12 Nov 2026) — lihat `doc/plan/LAPORAN-V2.2.md`.
- **Server (Bab 7.3):** firewall (hanya 80/443 di load balancer; server aplikasi & database tertutup dari internet), SSH dengan key, fail2ban, update keamanan otomatis; MySQL & Redis hanya menerima koneksi dari server aplikasi (jaringan privat/WireGuard). `APP_DEBUG=false`, `.env`/`.git` tidak terakses.
- **Edge:** Cloudflare (DNS, TLS, CDN, WAF dasar). **Email:** layanan transaksional dengan SPF, DKIM, DMARC.
- **Data pribadi (Bab 10.2):** hanya data yang dibutuhkan LMS; **data kepegawaian sensitif (gaji, dokumen pribadi) tidak disimpan di LMS**; klasifikasi data, pembatasan akses nilai & data karyawan, jadwal retensi.
- **Dependensi & framework:** `composer audit` dan `npm audit` di CI; update bulanan; jadwal upgrade Laravel tahunan (jangan tertinggal lebih dari satu versi mayor).
- **Audit log MVP (D39):** perubahan nilai, akses lintas cabang, perubahan role, login admin.
- **Operasional keamanan:** review akses admin per kuartal; akses darurat terdokumentasi; dua provider (Hostinger, Biznet) dengan akun perusahaan + MFA.
