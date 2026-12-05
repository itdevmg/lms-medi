# M3 (Phase 3): Course & Class Management

> **Catatan arsip (Des 2026, D92–D100):** istilah staff/trainer/supervisor, konteks "Staff Training", dan `admin_unit` di dokumen ini sudah tidak berlaku; peran aktif: Super Admin, Admin Pusat, Admin Cabang, Instruktur, Mahasiswa.

**Status:** ✅ Selesai (kode, migration, seeder, 111 test hijau). Belum diuji manual di browser. Thumbnail course ditunda ke M4 (bersama infrastruktur upload privat).

## 1. Tujuan
Course sebagai unit pembelajaran utama dan class sebagai kelompok peserta.

## 2. Ruang Lingkup / Modul
- `Course`: course, kategori, status Draft/Published/Archived, thumbnail
- `ClassRoom`: class academic & staff training, instructor assignment, peserta

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `course_categories`
- `courses` (kode unik, konteks, status, objectives)
- `classes` (course, semester/periode, konteks)
- `class_instructors`

## 4. Permission
- `course.*`
- `class.*` (`class.manage_all` untuk akses luas)

## 5. Skenario Test Minimum
- [ ] Instructor hanya class miliknya (Policy)
- [ ] Course berisi riwayat tidak dihapus fisik (archive)
- [ ] Kode course unik
- [ ] Thumbnail upload tervalidasi
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `CourseCategorySeeder`, `CourseSeeder`, `ClassSeeder` (contoh)
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Hasil Implementasi
- **Modul `Course`** (`course.view/create/update/delete/publish`): course + kategori. `/admin/courses`, `/admin/course-categories`; `POST /admin/courses/{id}/publish|archive|restore`.
- **Modul `ClassRoom`** (key `class`; `class.view/create/update/delete/manage_all`): `/admin/classes` + pencarian instructor `/admin/classes/instructor-options`.
- **Modul `Teaching`** (`teaching.view`, default untuk role instructor): `/teaching/classes` (class milik saya) dan `/teaching/classes/{id}`.
- **Aturan di Service/Policy:** course baru selalu Draft + mencatat pembuat (status tidak dipercaya dari input); peralihan status Draft→Published/Archived, Published→Archived, Archived→Draft; hanya course Draft yang boleh dihapus (selain itu diarsipkan); kode course unik; slug kategori unik. Class hanya untuk course Published; konteks class diturunkan dari course (tidak disimpan ganda); Academic wajib semester dan tanpa tanggal sendiri, Staff Training wajib rentang tanggal dan tanpa semester; minimal satu instructor dan harus instructor aktif; nama class unik per course; perubahan instructor tercatat (old/new) di `activity_logs`.
- **Anti-IDOR:** daftar "My Classes" dibatasi di query (`class_instructors`); detail memakai `ClassRoomPolicy::view` (instructor yang ditugaskan atau pemegang `class.manage_all`). Student/Staff mendapat 403.
- **Kerangka:** `CrudService` mendapat hook `creationAttributes()`, `afterSave()`, dan pembatas `paginate(..., $scope)`; `ResourceForm` mendukung `textarea` dan `remote-multi`.
- **Seeder:** `CourseSeeder`, `ClassSeeder` (idempoten, local/staging).
- **Keputusan:** hanya Super Admin / pemegang `course.*`/`class.*` yang mengelola course & class (PRD: tugas Administrator); instructor mengelola materi/tugas/quiz pada M4+ dan melihat class yang diampu. Peserta ditambahkan lewat Enrollment (M5), bukan di class.

## 9. Detail Rancangan
**Aturan bisnis**
- `Course.status`: Draft → Published → Archived (enum `CourseStatus`); hanya Published yang terlihat peserta.
- `Course.context`: Academic | Staff Training (enum), satu Learning Engine.
- Course yang punya riwayat (class/enrollment/nilai) hanya bisa **di-archive**, bukan dihapus.
- `Class` mengaitkan course + periode (semester untuk Academic; training period untuk Staff) + minimal 1 instructor.
- Instructor mengelola hanya class yang ditugaskan (Policy), kecuali `class.manage_all`.
- Peserta ditambahkan melalui modul Enrollment (M5), bukan langsung di class.

**Kolom inti**: `course_categories(name,slug)`, `courses(code unique,title,description,objectives,category_id,context,status,thumbnail_path,created_by)`, `classes(course_id,name,context,semester_id null,starts_on,ends_on,capacity null,status)`, `class_instructors(class_id,user_id,role)` unique(class_id,user_id).

**Rute/halaman**: `/admin/courses`, `/admin/course-categories`, `/admin/classes` (+ `/instructor/classes` untuk kelas saya) · `Course/{Index,Create,Edit}`, `Class/{Index,Create,Edit,Show}`.

**Service**: `CourseService` (`publish`, `archive`), `ClassService` (`assignInstructor`).

**Menu**: Learning → Courses, Classes. Instructor: My Classes.

> Thumbnail mengikuti `06-FILE-UPLOAD-STORAGE.md`.

## 10. Penyesuaian Laporan Kajian v2.2
- **Template course pusat** dipakai 5 cabang; kelas dibuat per cabang/angkatan → **M4b** (course) dan **M2b** (cabang pada class).
- Label konteks `Staff Training` ditampilkan sebagai **Staff Onboarding** di UI (nilai enum `staff_training` tidak diubah; D44). Laporan: LSP Pariwisata Bali hanya onboarding, bukan sertifikasi.
- Class mendapat **kode join** untuk pendaftaran mandiri (M5) dan **angkatan** (cohort).

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
