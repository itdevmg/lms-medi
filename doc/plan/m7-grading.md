# M7 (Phase 7): Grading & Gradebook

> **Catatan arsip (Des 2026, D92–D100):** istilah staff/trainer/supervisor, konteks "Staff Training", dan `admin_unit` di dokumen ini sudah tidak berlaku; peran aktif: Super Admin, Admin Pusat, Admin Cabang, Instruktur, Mahasiswa.

**Status:** ✅ **Selesai** (264 test hijau, PHPStan 0, Pint, `tsc`, build, anggaran JS OK). Lihat §10.

## 1. Tujuan
Penilaian otomatis & manual, gradebook, nilai akhir, riwayat nilai.

## 2. Ruang Lingkup / Modul
- `Grading`: auto grading objektif, manual essay/assignment, gradebook, bobot, final score, feedback

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `grade_items`
- `grades`
- `grade_histories`
- `grading_weights`

## 4. Permission
- `grading.view`
- `grading.manage`

## 5. Skenario Test Minimum
- [ ] Unit test formula nilai akhir & bobot
- [ ] Perubahan nilai tercatat (audit + history)
- [ ] Student hanya nilai sendiri
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `GradingSeeder` (bobot contoh)
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Detail Rancangan
**Aturan bisnis**
- Auto grading: multiple_choice/true_false/short_answer (pencocokan terkontrol); essay & assignment: manual.
- Gradebook per class: komponen (`grade_items`) berbobot; total bobot = 100%.
- Nilai akhir dihitung di `FinalScoreCalculator` (pure, unit-tested) dari komponen; pembulatan konsisten.
- Nilai baru terlihat peserta setelah dipublikasikan.
- Perubahan nilai: simpan di `grade_histories` + `activity_logs`.

**Kolom inti**: `grade_items(class_id,source_type,source_id,name,weight,max_score)`, `grades(grade_item_id,user_id,score,feedback,graded_by,published_at)` unique(grade_item_id,user_id), `grade_histories(grade_id,old_score,new_score,changed_by,reason,created_at)`.

**Rute/halaman**: `/instructor/classes/{class}/gradebook`, `/instructor/submissions/{submission}/grade`, `/learn/{class}/grades` (peserta).

**Service**: `GradingService` (`gradeSubmission`, `gradeAttempt`, `publish`), `GradebookService`, `FinalScoreCalculator`.

**Menu**: Learning → Gradebook (Instructor); My Grades (peserta).

> Detail integritas: `07-ASSESSMENT-INTEGRITY.md`.

## 9. Penyesuaian Laporan Kajian v2.2
- **Export Excel** gradebook (queue `reports`); nilai resmi tetap di sistem akademik — LMS hanya menyimpan nilai pembelajaran (di luar cakupan: SIAKAD, transkrip resmi).
- Perubahan nilai wajib masuk **audit log** (MVP #12) dengan nilai lama/baru, pelaku, cabang.
- Dosen hanya menilai kelas yang diampu; Admin Cabang melihat cabangnya (isolasi M2b).

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## 10. Hasil Implementasi
- **Quiz otomatis:** begitu attempt dikumpulkan (event `AttemptSubmitted` → listener modul Grading), pilihan ganda/benar-salah dinilai dari kunci, isian singkat dengan pencocokan terkontrol (abaikan huruf besar/kecil & spasi berlebih), soal tanpa jawaban = 0. Ada esai terjawab → status `needs_review`; selain itu `graded`. Nilai komponen quiz = **persentase attempt terbaik** yang sudah dinilai. Penilaian berjalan sinkron (O(jumlah soal), ringan); dapat dibungkus job antrean pada M14 bila uji beban perlu.
- **Esai manual** (`/admin/attempts/{id}`): pengajar melihat jawaban berdampingan dengan kunci, memberi poin (0–poin soal) + umpan balik, boleh menilai ulang; attempt menjadi `graded` bila tak ada esai tersisa.
- **Tugas** (`/admin/submissions/{id}/grade`): hanya versi terbaru; nilai 0–maks; **penalti keterlambatan** dihitung server (`FinalScoreCalculator::withPenalty`) → `score` (mentah) dan `final_score`; opsi "kembalikan untuk revisi" hanya bila tugas mengizinkan kumpul ulang (peserta boleh kumpul versi baru). Keterlambatan kini disimpan (`is_late`) karena status berubah saat dinilai.
- **Gradebook** (`/admin/gradebook/{class}`): komponen dibuat otomatis dari tugas/quiz terbit; bobot persen (total ≤ 100, **penerbitan mensyaratkan total tepat 100%**); **terbit per komponen** (penyimpangan dari rancangan: `published_at` ada di `grade_items`, bukan `grades`; bobot di `grade_items` sehingga tabel `grading_weights` tidak diperlukan). Tabel peserta × komponen + nilai akhir (komponen kosong = 0).
- **Rumus** satu tempat, diuji unit (`FinalScoreCalculator`): Σ bobot × (skor/maks), dibatasi 0–100, pembulatan 2 desimal half-up; nilai sementara peserta dinormalkan ke komponen yang sudah terbit.
- **Riwayat & audit:** `GradeRecorder` adalah satu-satunya penulis nilai; setiap perubahan menulis `grade_histories` (lama/baru, pelaku — null = sistem, alasan) dan `activity_logs` `grade.updated` (cabang, class, peserta). Nilai yang tidak berubah tidak menambah riwayat.
- **Peserta (My Grades, mobile-first):** hanya nilai & umpan balik komponen yang **sudah diterbitkan**; skor quiz dan nilai tugas pada halaman masing-masing juga mengikuti aturan itu; tidak pernah melihat nilai orang lain.
- **Izin:** `grading.view|manage` (instructor/trainer: keduanya; Admin Cabang: hanya lihat), `mygrade.view` (student/staff). Hak atas class lewat `ClassRoomPolicy::manage`; cabang lain 404.
- **Seeder:** `GradingSeeder` (bobot 40/30/30 PHT101 Denpasar, satu tugas dinilai 85, komponen tugas diterbitkan; juga menilai attempt lama yang masih `submitted`).
- **Belum:** ekspor Excel gradebook (dikerjakan bersama laporan, M10), penilaian massal, rubrik, kurva/penyesuaian nilai massal, dan pengiriman nilai ke sistem akademik (di luar cakupan).

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
