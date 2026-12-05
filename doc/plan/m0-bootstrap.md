# M0: Bootstrap Arsitektur & Fondasi

**Status:** ✅ Selesai

## 1. Tujuan
Fondasi modular monolith, autentikasi, RBAC, user management, audit trail, health & backup.

## 2. Ruang Lingkup / Modul
- Core (`ModuleServiceProvider`, `make:module`, `module:list`)
- Auth, Role, User, Audit, Health, Dashboard (placeholder)

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `users` (+soft delete, `must_change_password`)
- `roles`, `permissions`, pivot Spatie
- `activity_logs`
- `cache`, `jobs`, `sessions`

## 4. Permission
- `dashboard.view`
- `role.*`
- `user.*`

## 5. Skenario Test Minimum
- [ ] Login/logout, lockout, force-change-password
- [ ] CRUD role & user, guard Super Admin
- [ ] Health check & backup
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `RolePermissionSeeder`, `DatabaseSeeder` (admin awal dari `config/seeding.php`)
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Yang Sudah Tersedia
- **Core:** `ModuleServiceProvider` (auto-discovery modul, route, migration), `ModuleRegistry`, `make:module`, `module:list`, `BackupDatabaseCommand`.
- **Auth:** login/logout, lockout 5x/menit (email+IP & IP), `must_change_password` + halaman ganti password, regenerasi sesi.
- **Role:** CRUD role, role bawaan terlindungi, assign permission per modul.
- **User:** list/search/filter/sort/pagination, create, edit, delete (soft), guard Super Admin, invalidasi sesi.
- **Audit:** `ActivityLogger` → `activity_logs`.
- **Health:** pemeriksaan scheduler, queue, umur backup.
- **Frontend:** layout auth/authenticated, sidebar dinamis dari `Module::navigation()`, `DataTable`, `RowActions`, `ConfirmDialog`, Base-UI (`base-nova`).
- **Kualitas:** 45 test Pest, PHPStan level 7, Pint, `tsc`.
- **Akun awal:** dari `config/seeding.php` (`SEED_ADMIN_EMAIL`/`SEED_ADMIN_PASSWORD`) — ganti sebelum produksi.

## 9. Penyesuaian Laporan Kajian v2.2
- Fondasi M0 selaras dengan laporan (modular monolith, audit log). Yang belum: Redis/Horizon, S3, CI/CD, Docker → **M14**.

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
