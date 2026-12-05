# M1 (Phase 1): Foundation & Access Management

> **Catatan arsip (Des 2026, D92–D100):** istilah staff/trainer/supervisor, konteks "Staff Training", dan `admin_unit` di dokumen ini sudah tidak berlaku; peran aktif: Super Admin, Admin Pusat, Admin Cabang, Instruktur, Mahasiswa.

**Status:** ✅ Selesai (kode, migration, seeder, dan 65 test hijau). Belum diuji manual di browser; email reset memakai `MAIL_MAILER=log` di local.

## 1. Tujuan
Melengkapi akses: profil pengguna, reset password, dan pola Policy yang dipakai modul berikutnya.

## 2. Ruang Lingkup / Modul
- Auth: forgot/reset password (token sekali pakai, throttle)
- User: profil diri (`/profile`), status aktif/nonaktif
- Policy dasar + contoh test otorisasi
- Permission Management (tampilan permission per modul di Role UI — sudah ada, verifikasi)

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `password_reset_tokens` (sudah ada di migrasi users)
- `users.is_active` (bila nonaktif dibedakan dari hapus)

## 4. Permission
- `user.*`
- `profile.update` (diri sendiri, tanpa permission khusus)

## 5. Skenario Test Minimum
- [x] User nonaktif tidak bisa login (pesan sama dengan kredensial salah)
- [x] Reset password kedaluwarsa/sekali pakai/tanpa enumerasi akun
- [x] User tidak bisa mengubah profil orang lain
- [x] Policy: non-Super Admin tidak bisa menyentuh Super Admin (403)
- [x] Super Admin terakhir aktif tidak bisa dihapus/diturunkan/dinonaktifkan
- [x] Seeder demo idempoten
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `RolePermissionSeeder` (idempoten); seeder contoh user per role di env local
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Hasil Implementasi
- **Migration:** `2026_11_11_000001_add_is_active_to_users_table` (`is_active` boolean default true, indeks).
- **Auth:** `PasswordResetService` (+ `ForgotPasswordController`, `ResetPasswordController`, FormRequest). Rute guest `/forgot-password`, `/reset-password/{token}` dengan throttle; token sekali pakai, kedaluwarsa 60 menit; hanya akun aktif & belum dihapus; reset menutup semua sesi, mencabut `must_change_password`, dan tercatat di `activity_logs` (`user.password_reset`). Respons "lupa password" selalu sama.
- **Login:** akun nonaktif/terhapus ditolak dengan pesan yang sama seperti kredensial salah.
- **Profile (modul baru):** `GET/PUT /profile`, hanya nama yang bisa diubah (email/role oleh Super Admin), tanpa `{id}` di rute sehingga tidak ada IDOR. Tautan "Ganti password" ke halaman yang ada.
- **User:** status aktif/nonaktif (form, daftar, audit, sesi dimatikan saat dinonaktifkan); `UserPolicy` didaftarkan lewat `Module::policies()` (kemampuan baru modul) menggantikan pengecekan manual `assertCanTouch`. Perilaku berubah: menyentuh Super Admin tanpa hak kini **403**, bukan galat validasi.
- **Seeder:** `DemoUserSeeder` (instructor/student/staff, hanya local/staging/testing) dipanggil dari `DatabaseSeeder` di local/staging. Jalankan satuan: `php artisan db:seed --class=DemoUserSeeder`.
- **Core:** `Module::policies()` + registrasi otomatis di `ModuleServiceProvider`.

## 9. Detail Rancangan
**Aturan bisnis**
- Email unik (termasuk akun soft-deleted); akun nonaktif/terhapus tidak bisa login.
- Reset password: token sekali pakai, kedaluwarsa 60 menit, throttle 5/menit; setelah reset, semua sesi lain ditutup.
- Profil: pengguna hanya mengubah nama, password, dan data profil miliknya; email/role diubah Super Admin.
- Policy dasar sebagai contoh pola: `UserPolicy` (view/update/delete + guard Super Admin).

**Kolom/perubahan**: `users.is_active` (boolean, default true) bila status aktif/nonaktif dibedakan dari hapus; `password_reset_tokens` (sudah ada).

**Rute/halaman**: `GET/POST /forgot-password`, `GET/POST /reset-password/{token}` (guest) · `GET/PUT /profile` · `Auth/ForgotPassword`, `Auth/ResetPassword`, `Profile/Edit`.

**Service**: `AuthService` (+`sendResetLink`, `resetPassword`), `ProfileService`.

**Menu**: Dashboard · System → Role & Permission, User Management.

> Reset password memerlukan mail; default `MAIL_MAILER=log` di local.

## 10. Penyesuaian Laporan Kajian v2.2
- **Login email/NIM/NIP**, **MFA** (admin wajib; dosen dianjurkan), dan **rate limit per akun** (bukan per IP; whitelist IP cabang) → dikerjakan di **M12**. Catatan kesenjangan: `AuthService` saat ini mengunci berdasarkan email+IP **dan IP saja** — dalam skenario NAT cabang, ratusan login dari satu IP dapat mengunci satu kampus (Laporan v2.2 §8.1/10.1).
- Persetujuan kebijakan privasi saat aktivasi akun (M12).
- Audit login admin termasuk MVP #12 (login berhasil/gagal admin dicatat).

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
