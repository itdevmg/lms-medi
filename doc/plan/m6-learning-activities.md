# M6 (Phase 6): Learning Activities: Assignment & Quiz

> **Catatan arsip (Des 2026, D92–D100):** istilah staff/trainer/supervisor, konteks "Staff Training", dan `admin_unit` di dokumen ini sudah tidak berlaku; peran aktif: Super Admin, Admin Pusat, Admin Cabang, Instruktur, Mahasiswa.

**Status:** ✅ **Selesai** — M6a (Assignment & Submission) dan M6b (Question Bank, Quiz, Attempt). Penilaian dan nilai ada di M7. (243 test hijau, PHPStan 0, Pint, `tsc`, build, anggaran JS OK; alur ujian diverifikasi di Chrome 360 px.)

## 1. Tujuan
Tugas dan evaluasi: assignment, submission, bank soal, quiz, attempt.

## 2. Ruang Lingkup / Modul
- `Assessment`: assignment + submission, question bank, quiz, attempt, answer

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `assignments`
- `assignment_submissions` (waktu, status, file)
- `questions`, `question_options`
- `quizzes`
- `quiz_attempts`, `quiz_answers`

## 4. Permission
- `assignments.*` (`assignments.grade` terpisah)
- `quizzes.*`
- `questions.*`

## 5. Skenario Test Minimum
- [ ] Submit setelah deadline mengikuti aturan assignment
- [ ] Batas attempt & time limit di server
- [ ] Kunci jawaban tidak dikirim ke peserta
- [ ] Student tak bisa lihat submission orang lain
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `AssessmentSeeder` (contoh soal & quiz)
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Detail Rancangan
**Aturan bisnis**
- Assignment: judul, deskripsi, lampiran, `due_at`, `max_score`, kebijakan keterlambatan (izinkan/tolak/penalti), status published.
- Submission: `submitted_at` dari server; status not_submitted/submitted/late/graded/returned_for_revision; revisi = versi baru.
- Question types (enum): multiple_choice, true_false, short_answer, essay. Bank soal dapat dipakai ulang antar quiz.
- Quiz: `time_limit`, `max_attempts`, `passing_score`, jadwal, randomisasi (opsional).
- Aturan integritas: lihat `doc/security/07-ASSESSMENT-INTEGRITY.md`.

**Kolom inti**: `assignments(class_id,title,description,due_at,max_score,late_policy,is_published)`, `assignment_submissions(assignment_id,user_id,version,status,submitted_at,file_*,note)`, `questions(course_id,type,body,points)`, `question_options(question_id,body,is_correct)`, `quizzes(class_id,title,time_limit_min,max_attempts,passing_score,available_from,available_until,is_published)`, `quiz_questions(quiz_id,question_id,position)`, `quiz_attempts(quiz_id,user_id,started_at,submitted_at,status,score)`, `quiz_answers(attempt_id,question_id,option_id|text,is_correct,points)`.

**Rute/halaman**: Instructor: `/instructor/classes/{class}/assignments|quizzes|question-bank` · Peserta: `/learn/{class}/assignments/{a}`, `/learn/{class}/quizzes/{q}/attempt`.

**Service**: `AssignmentService`, `SubmissionService`, `QuestionBankService`, `QuizService`, `QuizAttemptService` (`start`, `answer`, `submit`).

**Menu**: Learning → Assignments, Quizzes, Question Bank (Instructor); My Assignments, My Quizzes (peserta).

> Auto-grading objektif dilakukan di M7.

## 9. Penyesuaian Laporan Kajian v2.2
**Quiz/ujian (desain khusus ujian serentak, Laporan §8.2):**
- Soal dimuat **sekali** saat attempt dimulai; pindah soal di browser tanpa reload penuh; satu soal per layar di ponsel.
- **Autosave** endpoint JSON ringan dengan debounce; **upsert** pada kunci unik `(attempt, soal)` — aman bila terkirim ganda; jawaban juga disimpan sementara di browser dan dikirim ulang otomatis saat koneksi kembali.
- **Timer di server** (waktu mulai + durasi); jam ponsel tidak dipakai. **Submit akhir idempoten**; penilaian otomatis & rekap nilai di **queue**.
- **Acak** urutan soal dan opsi; **bank soal lebih besar** dari jumlah soal yang ditampilkan; batas attempt.
- Target uji: 1.000 peserta serentak, autosave p95 < 300 ms, **nol jawaban hilang/duplikat** (`doc/ops/02-kapasitas-load-test.md`).
**Tugas:** upload **file/teks/tautan**, tenggat & keterlambatan, feedback, **resubmit opsional**; foto langsung dari kamera + **kompresi di klien (≤1.600 px)**, batas 10 MB, progress bar; file langsung ke object storage (presigned URL). Burst 800 submit/10 menit harus lulus.
**Jadwal ujian bergelombang** per cabang (selisih 10–15 menit) dan **pembekuan rilis 48 jam** sebelum ujian besar adalah aturan operasional (`doc/ops/03`).

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## 10. Hasil M6a — Assignment & Submission (216 test hijau, PHPStan 0, Pint, `tsc`, build OK)
- **Modul `Assignment`** (admin class/pengampu): CRUD tugas per class (`organization_id`/`branch_id` diturunkan dari class), tenggat (WITA), nilai maks, kebijakan terlambat (`allow` / `reject` / `penalty` + persen), kumpul ulang, terbit. Hak mengelola satu sumber: `ClassRoomPolicy::manage` (dipakai juga Enrollment). Akses satu tugas selalu melewati hak class-nya (instructor lain satu cabang → 403; cabang lain → 404). Class tidak dapat dipindah.
- **Modul `Submission`** (peserta mobile-first): daftar tugas dari class tempat enrollment **aktif** (hanya yang terbit), rincian + riwayat versi sendiri, kumpul teks/tautan https/berkas. **Waktu kirim, status terlambat, dan nomor versi ditetapkan server** (tugas dikunci `lockForUpdate` agar kirim ganda tidak merusak versi); revisi = versi baru, versi lama tetap (append-only); kebijakan `reject` menolak setelah tenggat; tanpa kumpul ulang → hanya satu kali.
- **Berkas:** disk privat, nama acak (`submissions/{assignment}/{uuid}.{ext}`), ekstensi + MIME allow-list, maks. 10 MB (`LEARNING_SUBMISSION_MAX_KB`); diunduh lewat Policy (pemilik + pengelola class), selalu `attachment` + `nosniff` + `no-store`. Foto **dikompres di browser** (≤ 1.600 px, JPEG) dengan bilah progres.
- **Pengelola** melihat semua versi pengumpulan satu tugas (`/admin/assignments/{id}/submissions`) dan mengunduh berkas; peserta lain tidak dapat melihat pengumpulan orang lain.
- **Izin:** `assignment.view|create|update|delete`, `submission.view|create|review`; instructor/trainer/admin cabang: tugas + review; student/staff: `submission.view|create`. Pengumpulan dibatasi 20/menit per akun.
- **Seeder:** `AssignmentSeeder` (4 tugas contoh termasuk satu draf dan satu lewat tenggat, satu pengumpulan terlambat).
- **Belum (M7):** penilaian, nilai & feedback (`assignment.grade`), status `graded`/`returned_for_revision`, penerapan penalti, `grade_histories`. **Belum:** unggah langsung ke object storage lewat presigned URL (menunggu S3 di M14; saat ini lewat aplikasi), uji burst 800 submit/10 menit (M14).

## 11. Hasil M6b — Question Bank, Quiz, Attempt
- **Modul `Question`** (bank soal per course, desktop-first): 4 tipe (pilihan ganda 2–6 opsi/satu benar, benar/salah, isian singkat 1–5 jawaban diterima, esai). Hak: pengampu course (`manageContent`) **dan** pembuat soal atau pengelola inti (`QuestionPolicy`); bank dipakai bersama seluruh class course (termasuk template pusat), sehingga hak menulis ditentukan penugasan mengampu, bukan cakupan cabang. **Soal yang sudah dipasang di quiz dikunci** (tidak diubah/dihapus) agar riwayat ujian utuh; opsi lama diganti lewat soft delete.
- **Modul `Quiz`** (admin class/pengampu): judul, petunjuk, batas waktu, maks. attempt, nilai lulus, jadwal buka/tutup (WITA), acak soal/opsi, **jumlah soal per attempt** (bank boleh lebih besar dari yang ditampilkan), terbit; soal dipilih dari bank course class itu. Setelah ada attempt, pengaturan yang memengaruhi hasil (soal, batas waktu, attempt, pengacakan) **dikunci**.
- **Modul `Attempt`** (peserta): daftar quiz, aturan + riwayat attempt, mulai/lanjutkan, mengerjakan, kumpulkan.
  - **Server memegang waktu:** `started_at`, `deadline_at` (= mulai + durasi, tidak melewati waktu tutup), `submitted_at`; toleransi jaringan 5 dtk; setelah itu jawaban ditolak (422) dan attempt ditutup `timed_out`. Sisa waktu yang tampil berasal dari server (resinkron di setiap autosave).
  - **Satu attempt berjalan per peserta**: klik/permintaan ganda memakai attempt yang sama (kunci baris + unique `(quiz, user, attempt_no)`); batas attempt dan jadwal diperiksa server.
  - **Acak tersimpan per attempt** (`layout`: urutan soal, tipe, urutan opsi) sehingga muat ulang tidak mengubah susunan; pilihan ganda diacak, benar/salah tetap.
  - **Autosave idempoten:** upsert `(attempt, soal)` lewat insert-or-ignore + update `seq <=`; kiriman ganda tidak membuat duplikat dan kiriman lama yang tiba terlambat tidak menimpa jawaban lebih baru. Submit idempoten.
  - **Kunci jawaban tidak pernah dikirim:** payload pengerjaan hanya `id` + `body` opsi (diuji pada props Inertia dan HTML); soal isian tidak membawa jawaban yang diterima.
  - **Browser:** satu soal per layar, penomoran dengan penanda terjawab, tombol 48 px, indikator Tersimpan/Menyimpan/Offline, **antrean cadangan di localStorage** yang dikirim ulang saat koneksi kembali, peringatan sebelum menutup halaman bila ada yang belum terkirim, hitung mundur berpatokan server, kumpul otomatis saat waktu habis. Halaman pengerjaan tanpa sidebar agar fokus.
- **Izin:** `question.*`, `quiz.*`, `attempt.view|take|review`. Instructor/trainer: bank soal + quiz + review attempt; Admin Cabang: quiz + review; Student/Staff: `attempt.view|take`. Autosave dibatasi 240/menit per akun, mulai 30/menit.
- **Seeder:** `QuizSeeder` (12 soal untuk PHT101 dan HSK101, 2 quiz: satu dengan 5 dari 8 soal, 15 menit, 2 attempt; satu tanpa batas waktu).
- **Belum (M7):** penilaian otomatis (objektif) dan manual (esai/isian), skor attempt, `needs_review`, nilai & kelulusan, kunci jawaban pada hasil, `grade_histories`. **Belum diuji:** beban 1.000 peserta serentak/autosave p95 < 300 ms (M14, `doc/ops/02`); pemakaian queue untuk rekap nilai (M7); pengacakan sudah ada tetapi anti-kecurangan lanjutan (log perangkat) belum.

## 12. Pemutar Course Peserta (modernisasi tampilan, Nov 2026)
Mengganti tampilan LMS lama (talentlms): daftar course → pemutar dengan daftar isi **per Week**, tiap week berisi materi lalu **quiz penutup week**.
- **Struktur:** Week = modul course (nomor dari urutan). `quizzes.course_module_id` (opsional) menempatkan quiz di akhir week; tanpa modul = quiz lepas di bagian "Tambahan". Form quiz punya pilihan "Quiz penutup week/modul" (hanya modul course class itu).
- **Progress:** `material_completions` (peserta menandai materi selesai lewat "Selesai & Lanjut", idempoten) + quiz dianggap selesai bila ada attempt terkumpul. **Persen dihitung backend** (`CoursePlayerService`: selesai/total item terlihat); frontend hanya menampilkan. Rekap/gradebook penuh tetap M8/M7.
- **Halaman** `/my/classes/{class}` (hanya enrollment aktif pada class itu): daftar isi di kiri (laci "Isi" di ponsel) dengan penanda selesai/sedang dibuka, konten di kanan, bilah progres, tombol Sebelumnya / Selesai & Lanjut; item aktif default = yang pertama belum selesai. Kartu My Courses menampilkan progres dan membuka pemutar ini.
- **Visibilitas:** hanya materi terbit; materi lokal hanya dari class itu; materi/quiz/class lain 404.
- **Data demo:** quiz PHT101 Week 1 (klasifikasi), Week 2 (etika pelayanan), HSK101 Week 1; 4 soal baru.
- **Penampil PDF** (pdf.js, dimuat malas — tidak menambah JS awal): per halaman, zoom, panah/nomor halaman, layar penuh, tombol unduh; berkas diambil dari endpoint privat yang memeriksa hak akses. Muat di ponsel: toolbar muat 360 px.
- **Video: hanya embed YouTube** (youtube.com, m.youtube.com, youtu.be); tidak ada unggah berkas video dan host lain (Vimeo/Drive) tidak lagi diterima (menggantikan sebagian D9).
- **Tidak dikerjakan (keputusan pemilik):** sertifikat penyelesaian course. **Belum:** gating berurutan (wajib selesai item sebelumnya).

## 13. Satu halaman course: quiz & tugas di pemutar, akses berurutan (13 Nov 2026)
- **Quiz dan tugas tampil di panel pemutar** (peserta tetap di halaman course): aturan, riwayat, form pengumpulan/mulai quiz. Mengerjakan ujian tetap membuka layar fokus penuh lalu **kembali ke quiz di pemutar**; mengumpulkan tugas juga kembali ke pemutar. Halaman mandiri `/my/quizzes/{id}` dan `/my/assignments/{id}` tetap ada (tautan langsung) dengan panel yang sama.
- **Urutan item per Week:** materi → quiz penutup → tugas (opsional). Penempatan tugas diatur pengajar per tugas: pilih Week tertentu, "Tugas lepas" (bagian *Tambahan*), atau tidak membuat tugas sama sekali. (Sebaran "semua Week / hanya Week 2" = buat tugas pada Week yang diinginkan.)
- **Akses berurutan (`SequentialAccess`, dapat dimatikan `LEARNING_SEQUENTIAL_ACCESS=false`):** Week berikutnya **terkunci sampai semua materi Week sebelumnya selesai (hijau)**; quiz sebuah Week terkunci sampai semua materi Week itu selesai; tugas ikut terkunci bila Week-nya terkunci. Ditegakkan **di server**: pemutar (alihkan + peringatan), halaman materi/lesson, unduhan berkas, mulai quiz, dan kumpul tugas. Pengelola tidak dibatasi. Di antarmuka item terkunci tampil dengan ikon gembok dan alasannya; tombol Berikutnya dinonaktifkan bila item berikutnya terkunci.
- **Belum:** pilihan kunci per kelas (saat ini satu aturan global lewat konfigurasi); menahan Week sampai quiz Week sebelumnya lulus (kini hanya materi).

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
