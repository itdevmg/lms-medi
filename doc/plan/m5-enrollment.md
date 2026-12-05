# M5 (Phase 5): Enrollment & Access Control

> **Catatan arsip (Des 2026, D92–D100):** istilah staff/trainer/supervisor, konteks "Staff Training", dan `admin_unit` di dokumen ini sudah tidak berlaku; peran aktif: Super Admin, Admin Pusat, Admin Cabang, Instruktur, Mahasiswa.

**Status:** ✅ **Selesai** (201 test hijau, PHPStan 0 error, Pint lulus, `tsc` + build OK). Lihat §10.

## 1. Tujuan
Menghubungkan peserta dengan course/class dan menjadi gerbang akses pembelajaran.

## 2. Ruang Lingkup / Modul
- `Enrollment`: Student Enrollment, Staff Training Assignment
- Status Pending/Active/Completed/Dropped/Suspended
- Policy akses belajar

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `enrollments` (user, class/course, konteks, status, riwayat; unique aktif per user+class)
- `enrollment_status_histories` (bila perlu)

## 4. Permission
- `enrollment.*`

## 5. Skenario Test Minimum
- [ ] Tanpa enrollment active → 403 ke materi
- [ ] Perubahan status tidak menghapus progress
- [ ] Tidak bisa enroll ganda
- [ ] Staff hanya training yang ditugaskan
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `EnrollmentSeeder` (contoh peserta per class)
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Detail Rancangan
**Aturan bisnis**
- `Enrollment.status` (enum): pending, active, completed, dropped, suspended.
- Tipe: Student Enrollment (Academic) dan Staff Training Assignment (Staff Training); jenis peserta harus sesuai konteks class.
- Unik: satu enrollment non-final per (user, class); riwayat tersimpan.
- Perubahan status **tidak menghapus** progress/nilai; setiap perubahan dicatat (`enrollment_status_histories` + audit).
- Capacity class dihormati; enroll massal dalam transaksi.
- Gerbang akses: materi, assignment, quiz mensyaratkan `active`.

**Kolom inti**: `enrollments(user_id,class_id,context,status,enrolled_at,completed_at null,enrolled_by)` unique(user_id,class_id); `enrollment_status_histories(enrollment_id,from,to,changed_by,reason,created_at)`.

**Rute/halaman**: `/admin/enrollments` (single & bulk), `/instructor/classes/{class}/participants` · `Enrollment/{Index,Create}`.

**Service**: `EnrollmentService` (`enroll`, `changeStatus`, `bulkEnroll`), `EnrollmentPolicy`, helper `Enrollment::grantsAccessTo()`.

**Menu**: Learning → Enrollments; Student/Staff → My Courses / My Trainings.

> Role `student` untuk Academic, `staff` untuk Staff Training — validasi kecocokan saat enroll.

## 9. Penyesuaian Laporan Kajian v2.2
- **Kode join** per kelas, **enroll massal** (impor Excel/daftar), **approval join** oleh Admin Cabang/Dosen; status Pending berfungsi sebagai antrean approval.
- Untuk staff: enrollment dibuat otomatis oleh **learning path** (M13), bukan manual.
- Gerbang akses konten: peserta hanya mengakses course sesuai enrollment **aktif** (menggantikan `viewContent` = pengelola di M4; D24).
- **Isolasi**: Admin Cabang hanya mengelola enrollment cabangnya; test akses negatif lintas cabang wajib (M2b).
- Halaman peserta (My Courses/Learning Path) **mobile-first**: kartu, bukan tabel (`doc/ops/04-mobile-standards.md`).

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## 10. Hasil Implementasi
- **Skema (migration `2026_11_18_000001`):** `enrollments` (unique `user_id+class_id`, ber-`organization_id`/`branch_id` yang diturunkan dari class, soft delete), `enrollment_status_histories` (hanya ditambah), kolom `classes.join_code` (unik). Enrollment tidak pernah dihapus; keluar/selesai adalah perubahan status.
- **Status & aturan** (`EnrollmentStatus`, satu sumber kebenaran): Pending → Active/Dropped; Active → Completed/Suspended/Dropped; Suspended → Active/Dropped; Dropped → Active (daftar ulang) / Pending (join ulang); Completed final. Kapasitas dihitung dari Active + Suspended, dicek dalam transaksi dengan `lockForUpdate` pada class. Hanya **Active** yang membuka akses materi.
- **Kelayakan peserta** (`ParticipantEligibility`): class Academic → pengguna aktif berperan `student`, class Staff Training → `staff`; profilnya harus pada organisasi class itu (dan cabang yang sama bila class bercabang). Daftar pilihan peserta ikut cakupan pemanggil.
- **Pengelola:** admin class (`class.update`, dibatasi cakupan) atau pengampu class (`EnrollmentPolicy::manageClass`). Daftar enrollment instructor dibatasi ke class yang diampunya di query. Cabang lain → 404.
- **Kode join:** dibuat/diganti/dinonaktifkan pengelola (`JoinCodeService`; 8 karakter tanpa karakter ambigu; kode lama otomatis tak berlaku; kode tidak ditulis ke audit). Peserta bergabung lewat `/my/courses/join` (throttle per akun) → status **Pending** → disetujui admin/dosen. Kode milik cabang lain tampak "tidak ditemukan".
- **Gerbang akses:** `CourseContentPolicy::viewContent` dan `ContentVisibility` kini memakai `EnrollmentAccess` — peserta aktif membaca materi inti + materi lokal **kelasnya sendiri** (materi lokal kelas lain = 404); pengelolaan konten tetap tertutup bagi peserta. Peserta tanpa cakupan organisasi tidak melihat course sama sekali (404).
- **Halaman:** Enrollment (daftar + filter, panel kode join, tombol peralihan status dengan konfirmasi, form daftar massal) dan **My Courses** (mobile-first: satu kolom, kartu, input/tombol 44 px, bukan tabel). Pemetaan badge status satu tempat di `resources/js/lib/enrollment-status.tsx`.
- **Izin:** `enrollment.view|create|update`, `learner.view|join`; instructor/trainer: lihat+ubah status (class miliknya), Admin Cabang: ketiganya, Student/Staff: `learner.*` + `learning.view`.
- **Seeder:** `EnrollmentSeeder` (6 mahasiswa Bali per cabang + penempatan, satu permintaan join Pending, satu staff pada pelatihan onboarding).
- **Belum:** impor massal dari Excel (M12), enrollment otomatis staff dari learning path (M13), halaman "Penugasan Staff" khusus Admin Unit (M13), progress per peserta (M8). Penyesuaian dari rencana awal: satu halaman peserta per filter class (`/admin/enrollments?class_id=`) menggantikan rute `/instructor/classes/{class}/participants`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
