# M2b: Isolasi Organisasi & Cabang, Role per Konteks

**Pembaruan (Des 2026):** jabatan (`positions`) dan konteks departemen *Staff* dihapus dari kode (D95); peran `admin_unit`/`trainer`/`supervisor`/`staff` dibatalkan, Admin Pusat ditambahkan (D94). Bagian terkait di bawah adalah arsip.

**Status:** 🟡 **Tahap A selesai** (isolasi data organisasi/cabang, cabang, jabatan, cakupan pengguna, peran baru, audit lintas cabang, rename `institutions` → `organizations`; 160 test hijau). **Tahap B belum dikerjakan:** izin per konteks memakai Spatie `teams` (lihat §10).

## 1. Tujuan

Memenuhi syarat inti Laporan v2.2 (Bab 3–4): **data, hak akses, dan laporan terpisah per organisasi dan cabang sejak hari pertama**, dan peran yang **melekat pada konteks** (satu orang bisa punya beberapa peran di konteks berbeda). Ini fondasi bagi semua modul berikutnya; menambahkannya setelah quiz/nilai ada jauh lebih mahal.

## 2. Ruang Lingkup

- **Organisasi:** **Mediterranean Bali** (kampus: mahasiswa + dosen, 5 cabang) dan **Mediterranean Corporate** (perusahaan: karyawan fungsional, tanpa cabang kampus) adalah dua organisasi **berbeda**; ditambah PT Las Olas Indonesia, E-Work Indonesia, MEDI GROUP HQ, LSP Pariwisata Bali (onboarding saja). Tabel `institutions` **sudah di-rename menjadi `organizations`** (D57; migration `2026_11_16_000001`, tanpa kehilangan baris).
- **Cabang:** 5 cabang Mediterranean Bali (`branches`, milik satu organisasi)(Cabang Denpasar, Bangli, Buleleng, ubud, Kerangasem).
- **Departemen & jabatan:** departemen sudah ada (M2); tambah `positions` (jabatan) untuk learning path onboarding.
- **Role per konteks:** aktifkan Spatie `teams` (`team_foreign_key` = konteks organisasi/cabang). Role baru: `admin_branch`, `admin_unit`, `trainer`, `supervisor` selain `super_admin`, `instructor`, `student`, `staff`.
- **Isolasi:** kolom `organization_id` (+ `branch_id`) pada tabel inti (`users` profil, `courses`/template, `classes`, `enrollments`, konten bila relevan, dst.), **global scope** + Policy; Super Admin dan peran pusat saja yang lintas cabang — dan **setiap akses lintas cabang masuk audit log**.
- **Cache & laporan:** key selalu menyertakan organisasi/cabang.

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)

- `organizations`, `branches(organization_id, code, name)`, `positions(organization_id, name)`
- Kolom baru: `organization_id`/`branch_id` pada `student_profiles`, `staff_profiles`, `classes`, `courses` (course pusat: `organization_id` + flag template), dan `departments` (sudah punya `organization_id`, hasil rename dari `institution_id`).
- Spatie: `model_has_roles`/`model_has_permissions` dengan kolom team (migrasi ulang tabel permission **tanpa kehilangan data**: migration additive + seeder penyesuaian, atas persetujuan).

## 4. Permission

- `organization.*` (sudah; mencakup cabang & jabatan), tambah `organization.scope` (kelola cakupan pengguna) dan `organization.cross_branch` (akses lintas cabang oleh peran pusat, tercatat di audit).

## 5. Skenario Test Minimum

- [x] **Akses negatif**: pengguna cabang A membuka/mengubah ID milik cabang B → 404 (class, course, daftar master, cabang) — `tests/Feature/ScopeIsolationTest.php`.
- [x] Admin Cabang hanya melihat/mengubah class cabangnya; admin tingkat organisasi melihat semua cabang organisasinya; organisasi lain tidak terlihat; Super Admin lintas cabang dan **tercatat di audit** (per rekaman, bukan daftar).
- [ ] Satu pengguna dengan peran **berbeda** di dua cabang: izin sesuai konteks aktif, bukan gabungan global → **Tahap B** (Spatie `teams`). Saat ini **data** per (organisasi, cabang) sudah terpisah, tetapi **izin** masih global per peran.
- [ ] Cache/laporan tidak tertukar antar cabang (key berisi organisasi/cabang) → berlaku saat cache/laporan dibangun (M8–M10).
- [x] Migrasi data M2–M4 tidak menghilangkan baris: backup dibuat lebih dulu (`db:backup`), migration additive dengan backfill.

## 6. Seeder

- `OrganizationSeeder` memuat **6 organisasi**: Mediterranean Bali (kode `UNI`, kampus), Mediterranean Corporate (`MCORP`), PT Las Olas Indonesia, E-Work Indonesia, MEDI GROUP HQ, LSP Pariwisata Bali; **5 cabang** hanya milik Mediterranean Bali (Denpasar, Bangli, Buleleng, Ubud, Karangasem); Fakultas Pariwisata dan Perhotelan (Perhotelan, Tata Boga, Spa dan Kebugaran) + jabatan/departemen staff Corporate; idempoten.
- `MediterraneanBaliCourseSeeder` / `MediterraneanBaliContentSeeder`: 12 course template (perhotelan, housekeeping, tata boga, spa, bahasa), 10 kelas di Denpasar/Ubud, dan materi contoh.
- `RolePermissionSeeder`: role & izin baru (hanya menambah).

## 7. Keamanan

`doc/security/01` (isolasi), `02` (kebocoran lintas cabang = risiko Tinggi), `05` (matriks peran per konteks).

## 8. Keputusan (diselesaikan di Tahap A)

- **`institutions` di-rename menjadi `organizations`** lewat migration yang dapat di-rollback (tabel + kolom `institution_id` → `organization_id` pada `faculties`/`departments`); kelas/berkas kode ikut diganti namanya (Institution → Organization). Disetujui karena data masih demo.
- Role Admin Cabang/Admin Unit/Trainer/Atasan ditambahkan sebagai role bawaan (D27 menggantikan D1).

## 9. Hasil Implementasi (Tahap A)
- **Skema (additive):** `branches`, `positions`, `user_scopes`; kolom `organization_id` + `branch_id` pada `courses`, `classes`, `student_profiles`, `staff_profiles` (indeks komposit; backfill dari relasi yang ada; cabang lama = null). Rename `institutions` → `organizations` (+ `institution_id` → `organization_id`).
- **Infrastruktur cakupan (`app/Core/Scope`):** `AccessScope` (pasangan organisasi/cabang; aturan **baca** vs **ubah**), `ScopeContext` (cakupan = `user_scopes` + organisasi/cabang dari profil; peran pusat = Super Admin atau `organization.cross_branch`), `AccessScopeGlobal` + trait `HasAccessScope` (global scope Eloquent, **deny-by-default** bila tidak punya cakupan), `ScopeGuard` (validasi saat membuat/mengubah: cabang milik organisasi & di dalam cakupan), `NullableBranchInput`. Konteks tanpa pengguna login (seeder, konsol, job) tidak dibatasi.
- **Model ber-cakupan:** Course, ClassRoom, StudentProfile, StaffProfile (organisasi + cabang); Branch, Position, Organization, Faculty, Department (per organisasi); StudyProgram (mengikuti departemen). Organisasi pada class/profil **diturunkan dari course/program/departemen**, bukan dari input.
- **Aturan:** class Academic wajib cabang; class onboarding boleh tanpa cabang; data **tanpa cabang** dapat dibaca seluruh organisasinya tetapi hanya diubah oleh cakupan yang meliputinya; instructor yang boleh ditugaskan dibatasi cakupan pelaksana; cabang yang dipakai tidak bisa dihapus; kode cabang unik per organisasi, nama jabatan unik per organisasi.
- **Peran baru:** `admin_branch`, `admin_unit`, `trainer`, `supervisor` (bawaan, tak dapat dihapus) dengan izin awal konservatif; `admin_branch` **belum** diberi `user.*` karena pengguna belum ber-cakupan (M12).
- **Audit lintas cabang:** peran pusat yang melihat/menambah/mengubah/menghapus satu rekaman di luar cakupannya sendiri menulis `scope.cross_branch_access`.
- **UI:** halaman Cabang, Jabatan, Cakupan Pengguna (tab cakupan hanya untuk pemegang izin); pilihan organisasi/cabang pada form Course, Class, Profil Mahasiswa, Profil Staff; kolom & filter cabang di daftar.
- **Seeder:** `OrganizationSeeder` (5 organisasi, 5 cabang, 3 jabatan), `CourseSeeder`/`ClassSeeder`, `DemoProfileSeeder` (cabang + cakupan), akun demo `adminbranch@example.com` (Admin Cabang Denpasar).

## 10. Tahap B — Peran per Konteks (Spatie `teams`) — belum dikerjakan
Laporan v2.2 meminta peran melekat pada konteks. Tahap A memisahkan **data** per organisasi/cabang, sedangkan **izin** tetap global per peran. Mengaktifkan `teams` mengubah primary key pivot role/izin, semantik `Gate::before` (Super Admin), cache izin, dan semua penugasan peran (UserService, seeder, helper test, `User::role()`), sehingga risikonya tinggi dibanding manfaatnya: manfaat nyata hanya muncul bila **satu orang butuh izin berbeda di konteks berbeda** — sementara data mereka sudah terisolasi. Rencana bila dibutuhkan: backup + uji di `lms_test`; migration pivot ber-kolom team (konteks pusat = 0); middleware konteks aktif per request; pengecekan Super Admin yang tidak bergantung team; regresi seluruh suite.

## 11. Catatan Teknis & Keterbatasan
- Pencarian pengguna untuk profil/cakupan (`profile-user-options`) belum dibatasi cakupan (rutenya hanya untuk pemegang `organization.create|scope`, saat ini peran pusat).
- Data demo menyisakan departemen "HC" ganda di organisasi kampus (sisa seeder lama); penghapusannya belum dilakukan.
- Modul baru M5+ **wajib** memakai `HasAccessScope` dan test akses negatif (`.agents/skills/new-module`).

## Aturan Wajib Setiap Milestone

- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
