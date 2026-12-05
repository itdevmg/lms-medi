# M2 (Phase 2): Organization & Academic Foundation

**Catatan:** entitas `Institution` pada M2 kini bernama `Organization` (M2b, D57).

**Pembaruan (Des 2026, D99):** fakultas dan departemen dihapus dari kode; hierarki kini Organization → Program Studi (`study_programs.organization_id`), dan dosen terikat ke organisasi. Rincian Faculty/Department di bawah adalah arsip.

**Status:** ✅ Selesai (kode, migration, seeder, 90 test hijau). Belum diuji manual di browser.

## 1. Tujuan
Struktur organisasi dan periode akademik. Konteks Academic dan Staff memiliki aturan terpisah.

## 2. Ruang Lingkup / Modul
- `Organization`: Organization, Faculty, Department, Study Program, Division (staff)
- `Academic`: Academic Year, Semester, periode aktif

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `organizations`
- `faculties`
- `departments` (konteks academic/staff)
- `study_programs`
- `academic_years`
- `semesters` (1 aktif)
- `student_profiles`, `staff_profiles` (relasi ke `users`)

## 4. Permission
- `organization.*`
- `academic.*`

## 5. Skenario Test Minimum
- [ ] Hanya satu semester/tahun aktif
- [ ] Unique kode organisasi/prodi
- [ ] Data periode lama tetap bisa dibaca
- [ ] Hapus unit yang dipakai ditolak/soft delete
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `OrganizationSeeder` (contoh organisasi, fakultas, prodi), `AcademicPeriodSeeder`
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Hasil Implementasi
- **Modul `Organization`** (`organization.*`): Organization, Faculty, Department (konteks Academic/Staff), StudyProgram, StudentProfile, StaffProfile. Rute `/admin/organization/{institutions|faculties|departments|study-programs|student-profiles|staff-profiles}`.
- **Modul `Academic`** (`academic.*`): AcademicYear dan Semester. Rute `/admin/academic/{years|semesters}` + `POST .../{id}/activate`.
- **Aturan yang ditegakkan di Service** (bukan frontend): Academic wajib punya fakultas sesama organisasi, Staff tidak boleh punya fakultas; program studi hanya di departemen Academic; tahun akademik tidak tumpang tindih dan semester harus di dalam tahunnya dan tidak saling tumpang tindih; satu tahun/semester aktif; semester hanya bisa diaktifkan bila tahunnya aktif; yang aktif tidak bisa dihapus; entitas yang masih punya turunan tidak bisa dihapus; profil mahasiswa hanya untuk role Student, profil staff untuk Staff (departemen Staff) atau Instructor (departemen Academic); pemilik profil tidak dapat dipindah.
- **Soft delete** semua entitas; kode unik juga memperhitungkan baris yang sudah di-soft-delete; setiap tambah/ubah/hapus/aktivasi tercatat di `activity_logs`.
- **Kerangka bersama (DRY):** `App\Core\Crud\{CrudService, CrudController, CrudRoutes}` di backend; `ResourceForm`, `ResourceIndex`, `CrudRowActions`, `SectionTabs`, `ActiveBadge` di frontend. Entitas baru = konstanta + hook `guardSave/guardDelete` + definisi field.
- **Pencarian pengguna untuk profil:** `GET /admin/organization/profile-user-options?kind=student|staff&q=` (dropdown cari-ke-server, hanya pengguna aktif tanpa profil).
- **Seeder:** `OrganizationSeeder`, `AcademicPeriodSeeder` (idempoten; dipanggil dari `DatabaseSeeder` hanya di local/staging; tidak mengaktifkan periode).
- **Keputusan:** Division (staff) tidak dibuat (YAGNI; PRD "jika dibutuhkan"). Izin satu set per modul (`view/create/update/delete`), belum per entitas.

## 9. Detail Rancangan
**Aturan bisnis**
- Hierarki Academic: Organization → Faculty → Department → Study Program. Staff: Organization → Department → Division (opsional). Dua konteks **tidak** dipaksa berbagi aturan.
- Kode unik per organisasi (`faculties.code`, `study_programs.code`).
- Hanya **satu** `academic_year` aktif dan **satu** `semester` aktif; mengaktifkan yang baru menonaktifkan yang lama (dalam transaksi).
- Semester berada dalam rentang tahun akademik; tanggal tidak boleh tumpang tindih.
- Unit/periode yang sudah dipakai tidak dihapus fisik (soft delete/arsip).
- Student dan Staff adalah role akses sekaligus **profil terpisah** dari `users` (tabel `users` hanya identitas & kredensial): `student_profiles` (NIM, prodi, angkatan) dan `staff_profiles` (NIP/employee number, department).

**Kolom inti**: `institutions(id,code,name)`, `faculties(organization_id,code,name)`, `departments(faculty_id|organization_id,context,code,name)`, `study_programs(department_id,code,name,degree)`, `academic_years(name,start_date,end_date,is_active)`, `semesters(academic_year_id,name,start_date,end_date,is_active)`, `student_profiles(user_id unique,nim unique,study_program_id,cohort_year)`, `staff_profiles(user_id unique,employee_number unique,department_id)`.

**Rute/halaman**: `/admin/organization/{organizations,faculties,departments,study-programs}` · `/admin/academic/{years,semesters}` — `Index/Create/Edit` + `{module}-form.tsx`.

**Service**: `OrganizationService`, `StudyProgramService`, `AcademicPeriodService` (`activate()`).

**Menu**: Academic → Organization, Academic Period.

> Data NIM/NIP bersifat sensitif; tampil hanya untuk yang berhak.

## 10. Penyesuaian Laporan Kajian v2.2
- Laporan v2.2 menuntut **5 organisasi + 5 cabang + departemen + jabatan** dan kolom `organization_id`/`branch_id` pada data inti. Struktur M2 (organisasi → fakultas → departemen → program studi) **tetap berguna untuk konteks akademik**, tetapi harus dilengkapi **cabang** dan **jabatan** serta isolasi per organisasi/cabang → **M2b**.
- `Division` tetap tidak dibuat (D20); unit bisnis staff dimodelkan sebagai organisasi + departemen + jabatan.
- Tambahkan `start_date` (tanggal mulai kerja) pada profil staff untuk tenggat relatif onboarding (M13).

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
