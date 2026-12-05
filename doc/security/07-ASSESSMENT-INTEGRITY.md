# 🧮 07 — ASSESSMENT & GRADING INTEGRITY

## 1. Prinsip
- Semua kalkulasi (skor quiz, nilai akhir, bobot, progress, kelulusan) **hanya di Service backend** dengan unit test; frontend hanya menampilkan.
- Waktu acuan = **waktu server** (bukan jam perangkat peserta).
- Data historis (attempt, submission, nilai) **append-only**; koreksi membuat catatan baru, bukan menimpa.

## 2. Quiz & Attempt
| Kontrol | Aturan |
| :--- | :--- |
| Jadwal | `available_from`/`available_until` divalidasi server saat mulai & kirim |
| Batas attempt | `max_attempts` dihitung dari `quiz_attempts` milik user; ditolak jika terlampaui |
| Time limit | `started_at` + `time_limit` disimpan server; jawaban setelah batas ditolak/ditandai terlambat |
| Kunci jawaban | Tidak ada di props Inertia/JSON selama attempt; hasil ditampilkan sesuai aturan quiz |
| Randomisasi | Urutan soal/opsi ditentukan server dan disimpan per attempt |
| Anti-ganda | Satu attempt `in_progress` per user per quiz (unique/lock) |
| Status | `in_progress → submitted → graded` (essay: `needs_review` sampai dinilai manual) |

## 3. Assignment & Submission
- Status: `not_submitted → submitted | late → graded | returned_for_revision`.
- `submitted_at` dicatat server; `late` ditentukan dari `due_at` dan kebijakan assignment (izinkan/tolak/penalti).
- Revisi: versi baru, versi lama tetap.

## 4. Nilai & Gradebook
- `grade_items` (komponen) + `grades` (nilai per peserta) + `grade_histories` (nilai lama, baru, pelaku, alasan, waktu).
- Bobot dikonfigurasi per class/course dan divalidasi (total = 100%).
- Nilai akhir dihitung ulang dari komponen (tidak menyimpan turunan tanpa alasan); jika di-cache, sumber kebenaran tetap komponen.
- Mengubah nilai membutuhkan `assignments.grade`/`grading.manage` **dan** kepemilikan class (atau `class.manage_all`).
- Setiap perubahan nilai → `activity_logs` (`grade.updated`) + `grade_histories`.

## 5. Visibilitas
- Student hanya melihat nilai miliknya dan hanya setelah **dipublikasikan** oleh instructor.
- Instructor melihat peserta class miliknya; Super Admin / pemegang permission.

## 6. Test Minimum
- [ ] Attempt melebihi batas ditolak; attempt setelah `available_until` ditolak.
- [ ] Jawaban setelah time limit tidak dihitung (atau ditandai).
- [ ] Props quiz selama attempt tidak mengandung `is_correct`/kunci.
- [ ] Rumus nilai akhir & bobot (unit test, termasuk batas dan pembulatan).
- [ ] Perubahan nilai menghasilkan `grade_histories` dan `activity_logs`.
- [ ] Student tidak bisa membaca nilai/submission student lain.

## 7. Desain Ujian Serentak (Laporan v2.2 Bab 8.2)
Sumber: Laporan Kajian Teknis LMS v2.2 (12 Nov 2026) — lihat `doc/plan/LAPORAN-V2.2.md`. Target desain: **1.000 peserta serentak**; beban ±60 req/dtk (autosave 30 dtk + pindah soal 45 dtk).
- Soal dimuat **sekali** saat attempt dimulai; pindah soal di browser tanpa reload; **satu soal per layar di ponsel**.
- **Autosave** lewat endpoint JSON ringan (debounce); **upsert** pada kunci unik `(attempt, soal)` — aman bila terkirim ganda. Jawaban juga disimpan sementara di browser dan **dikirim ulang otomatis** saat koneksi kembali.
- **Waktu dihitung di server** (waktu mulai + durasi); jam ponsel tidak dipakai.
- **Submit akhir idempoten**; penilaian otomatis dan rekap nilai di **queue**.
- **Acak** urutan soal dan opsi; **bank soal lebih besar** dari jumlah soal tampil.
- **Operasional:** jadwal ujian **bergelombang per cabang** (selisih 10–15 menit); login 15 menit sebelum ujian; **pembekuan rilis 48 jam** sebelum ujian besar; runbook & perpanjangan waktu (`doc/ops/03`).
- **Anti-kecurangan (risiko Sedang):** acak soal/opsi, bank soal besar, batas waktu, log perangkat; ujian penting tetap di lab cabang.
- **Kriteria uji:** autosave p95 < 300 ms; **nol jawaban hilang/duplikat**; 800 submit tugas/10 menit tersimpan semua (`doc/ops/02`).
- **Audit nilai (MVP #12):** setiap perubahan nilai mencatat nilai lama/baru, pelaku, cabang, waktu.
