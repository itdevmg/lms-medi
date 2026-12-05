# M8 (Phase 8): Learning Progress

**Status:** ✅ **Selesai** (276 test hijau, PHPStan 0, Pint, `tsc`, build, anggaran JS OK). Lihat §10.

## 1. Tujuan
Pelacakan penyelesaian lesson, course, dan riwayat belajar.

## 2. Ruang Lingkup / Modul
- `Progress`: lesson completion, course progress, completion status, learning history

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `lesson_progress`
- `course_progress` (hanya bila perlu disimpan; turunan dihitung ulang)
- `learning_histories`

## 4. Permission
- `progress.view`

## 5. Skenario Test Minimum
- [ ] Aturan progress konsisten (unit test)
- [ ] Riwayat tetap setelah periode berakhir
- [ ] Instructor lihat progress class miliknya
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `ProgressSeeder` (opsional, hanya local)
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Detail Rancangan
**Aturan bisnis**
- Lesson completion: otomatis (materi diselesaikan) atau manual sesuai tipe; dicatat sekali per (user, lesson).
- Course progress = lesson selesai ÷ lesson published (+ aktivitas wajib bila ditetapkan); satu rumus di `ProgressCalculator`.
- Completion status course: in_progress/completed; selesai memicu event (sertifikat dsb. pasca-MVP).
- Riwayat tetap setelah periode berakhir; "last accessed lesson" disimpan.

**Kolom inti**: `lesson_progress(user_id,lesson_id,class_id,completed_at,last_accessed_at)` unique(user_id,lesson_id,class_id), `learning_histories(user_id,class_id,event,subject_type,subject_id,created_at)`; `course_progress` hanya jika dibutuhkan performa (turunan dapat dihitung ulang).

**Rute/halaman**: `POST /learn/{class}/lessons/{lesson}/complete`, `/learn/{class}/progress`, `/instructor/classes/{class}/progress`.

**Service**: `ProgressService`, `ProgressCalculator`.

**Menu**: My Progress (peserta); Learning → Progress (Instructor/Super Admin).

> Listener Event dari M6/M7 memperbarui progress (bukan panggilan langsung antar modul).

## 9. Penyesuaian Laporan Kajian v2.2
- **Persentase penyelesaian** per course/learning path; **riwayat** disimpan. Laporan dan dashboard membaca **tabel ringkasan (agregat terjadwal)**, bukan menghitung ulang jutaan baris (Laporan §8.1).
- Log aktivitas belajar diproyeksikan ±16 juta baris/tahun: tabel dengan index `organization_id`/`branch_id`; **retensi:** diringkas/diarsipkan setelah 1 tahun (arsip ≠ hapus; persetujuan tertulis).

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## 10. Hasil Implementasi
- **Fondasi sudah ada sejak pemutar course:** `material_completions` (peserta menandai materi selesai) dan persen progress. M8 memusatkan rumus di `ProgressCalculator` (murni, diuji unit): selesai ÷ total item terlihat (materi terbit + materi lokal class itu + quiz terbit; tugas tidak termasuk penyebut), status `not_started`/`in_progress`/`completed`. Dipakai pemutar, kartu My Courses, rekap pengajar, dan My Progress — satu rumus.
- **Berbasis event (bukan panggilan langsung antar modul):** `MaterialCompleted` (Learner), `AttemptSubmitted` (Attempt), `AssignmentSubmitted` (Submission) → pendengar modul Progress menulis `learning_histories` (append-only; org/cabang ikut tercatat) dan memeriksa penyelesaian course.
- **`CourseCompleted`** dipicu **tepat sekali** per (peserta, class) saat semua item selesai (juga tercatat sebagai riwayat `course_completed`). Belum ada pendengar: tanpa sertifikat (keputusan pemilik); hanya titik sambung.
- **Rekap pengajar** `/admin/progress/{class}` (permission `progress.view`, hak lewat `ClassRoomPolicy::manage`; cabang lain 404): peserta aktif/selesai, progress, status, aktivitas terakhir, ringkasan (peserta, selesai, rata-rata). Dihitung dengan query agregat, bukan per peserta.
- **My Progress** `/my/progress` (mobile-first): progress per course yang dapat dibuka + 20 aktivitas terbaru; riwayat tetap terlihat setelah class selesai, dan hilang dari peserta hanya mengikuti aturan masa akses (D79).
- **Seeder:** `ProgressSeeder` (hanya lokal): 3 peserta PHT101 Denpasar menyelesaikan sebagian materi lewat service; juga melengkapi riwayat bagi penyelesaian lama.
- **Disengaja belum:** (1) "last accessed lesson" tidak dicatat per pembukaan halaman (menghindari tulis di setiap GET dan lonjakan baris; aktivitas terakhir = kejadian riwayat terakhir); (2) tabel ringkasan agregat terjadwal untuk dashboard/laporan skala besar dikerjakan bersama M10–M11 (rekap per class saat ini cukup cepat); (3) retensi/pengarsipan riwayat > 1 tahun menunggu persetujuan tertulis (tidak pernah hapus otomatis).

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
