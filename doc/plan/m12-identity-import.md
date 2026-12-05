# M12: Identitas Lanjutan & Pengguna Import

**Status:** 📋 Direncanakan (Modul MVP #1 dan #3 laporan)

## 1. Tujuan
Menutup kesenjangan identitas & pengguna dari Laporan v2.2: login dengan **email/NIM/NIP**, **MFA admin**, rate limit **per akun** (aman bagi NAT cabang), **import Excel**, aktivasi dan approval akun.

## 2. Ruang Lingkup
- **Login multi-identitas:** email, NIM (mahasiswa), NIP (dosen) — dipetakan dari `student_profiles.nim` / `instructor_profiles.employee_number` (profil dosen); pesan galat tetap seragam (tanpa enumerasi akun).
- **MFA (TOTP):** wajib untuk Super Admin/Admin Pusat/Admin Cabang; dianjurkan/wajib untuk dosen (putuskan; D32). Kode pemulihan; reset MFA oleh Super Admin tercatat di audit.
- **Rate limit per akun + IP:** ganti lockout IP-saja (`AuthService::ipKey`) menjadi per akun, dengan **whitelist IP cabang** (NAT). Tujuannya agar ratusan login dari satu IP kampus tidak dianggap serangan.
- **Import Excel** mahasiswa/dosen: unggah → validasi baris (pratinjau + laporan galat per baris) → eksekusi di **queue** (`files`/`default`), idempoten berdasarkan NIM/NIP/email, dalam transaksi per batch; password sementara + `must_change_password` (sudah ada).
- **Aktivasi & persetujuan akun:** status `pending → active`; approval oleh Admin Cabang/Unit; nonaktifkan (sudah ada `is_active`).
- **Persetujuan privasi** saat aktivasi akun (kebijakan privasi, D16).

## 3. Tabel (konseptual)
- `user_identifiers` (jenis, nilai unik) **atau** pemetaan langsung dari profil; `mfa_secrets`/kolom terenkripsi; `import_batches(user_id, type, status, summary)`, `import_rows` (galat per baris); `users.status` (pending/active/inactive) menggantikan/ melengkapi `is_active`; `privacy_consents`.
- Kolom sensitif (rahasia MFA) dienkripsi (`encrypted` cast).

## 4. Permission
- `user.import`, `user.approve`, `mfa.manage`.

## 5. Skenario Test Minimum
- [ ] Login dengan email, NIM, dan NIP; kredensial salah/akun nonaktif → pesan seragam.
- [ ] 300 login berurutan dari satu IP **tidak** mengunci akun lain; percobaan berulang pada **satu akun** tetap terkunci.
- [ ] Admin tanpa MFA diarahkan ke pengaturan MFA; kode salah ditolak; kode pemulihan sekali pakai.
- [ ] Import: baris valid masuk, baris salah dilaporkan; impor ulang tidak menggandakan; Admin Cabang hanya mengimpor ke cabangnya (M2b).
- [ ] Akun `pending` tidak bisa login sampai disetujui.

## 6. Seeder
- `DemoUserSeeder` diperluas (akun dengan NIM/NIP); berkas Excel contoh untuk uji di `tests/` (bukan data nyata).

## 7. Keamanan
`doc/security/01` §4 (autentikasi), `08` (persetujuan privasi), unggahan Excel mengikuti `06` (allow-list `xlsx`, ukuran, disk privat).

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
