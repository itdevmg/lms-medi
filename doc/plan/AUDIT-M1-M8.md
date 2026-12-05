# Audit Fondasi LMS (M1–M8) — 13 Nov 2026

> **Status tindak lanjut (13 Nov 2026):** Tahap 0, 1, dan 2 (§5) sudah dikerjakan — lihat §7. Sisa: K8 (akun massal/NIM/MFA → M12), K9 (pemindai malware → M14), T7, T9, T10, serta S1/S4/S5/S9–S12 (Tahap 3).

Audit oleh peran senior engineer terhadap kode dan dokumen yang ada. Dasar: pembacaan kode, 276 test (hijau), pengecekan langsung di browser untuk alur peserta/pengajar, dan pengecekan konfigurasi. Tidak ada kode yang diubah oleh audit ini. Pada setiap temuan: **keparahan**, **bukti**, **saran**.

## 0. Ringkasan
**Kuat:** isolasi organisasi/cabang (deny-by-default + test akses negatif), otorisasi satu sumber (`ClassRoomPolicy::manage`), pencatatan nilai satu pintu (`GradeRecorder`), ujian dengan waktu di server + autosave idempoten + kunci jawaban tidak bocor, soft delete dan larangan hapus otomatis, kerangka CRUD DRY, test kuat (276) dan gerbang kualitas (Pint, PHPStan, tsc, anggaran JS).

**Lemah:** (1) konsep "Class" belum cocok dengan proses bisnis MEDI (rombongan + paket matkul); (2) beberapa celah keamanan dasar yang harus ditutup sebelum pilot; (3) alur peserta/pengajar terpecah di banyak menu; (4) beberapa aturan "selesai/lulus" belum lengkap; (5) belum ada jaring pengaman operasional untuk ujian.

## 1. Kritis — tutup sebelum pilot
| # | Temuan | Bukti | Saran |
| :-- | :-- | :-- | :-- |
| K1 | **Akun Super Admin default `admin@gmail.com` / `admin123` dibuat `DatabaseSeeder` di semua lingkungan.** Hanya seeder demo yang dibatasi lingkungan; pembuatan admin tidak. | `database/seeders/DatabaseSeeder.php` (admin dibuat tanpa cek env), `config/seeding.php` (nilai bawaan) | Di `production`: wajib `SEED_ADMIN_PASSWORD` dari env, tolak nilai bawaan, paksa ganti password (`must_change_password`), dan MFA (M12). |
| K2 | **Tidak ada security headers global** (CSP, `X-Frame-Options`/`frame-ancestors`, `Referrer-Policy`, HSTS). `nosniff` hanya pada unduhan berkas. Tidak ada konfigurasi proxy tepercaya/https di belakang Cloudflare + load balancer. | grep header di `app/` dan `bootstrap/` hanya mengenai 3 controller unduhan | Middleware header + CSP mode *report-only* dulu (izinkan `frame-src youtube.com`), `trustProxies`, `forceScheme` produksi. |
| K3 | **Pembatasan login per IP**, bukan per akun. Satu cabang berbagi IP/NAT: beberapa salah password dapat mengunci seluruh cabang, sementara penyerang terdistribusi tidak terhenti. Laporan v2.2 meminta per akun. | `throttle:5,1` pada rute login; `RateLimiter` di `AuthService` | Kunci per (email + IP) dan per akun, notifikasi ke pengguna, pemulihan lewat admin. |
| K4 | **Sesi habis saat ujian → peserta terjebak.** Autosave memperlakukan 419 sebagai "offline" dan mencoba ulang selamanya; tidak ada jalur pulih. Sesi berumur 120 menit. | `use-exam-session.ts` (status 419 → offline + retry) | Deteksi 401/419: segarkan token CSRF, atau tampilkan "sesi berakhir — masuk lagi" tanpa kehilangan jawaban (antrean lokal sudah ada). Pertimbangkan perpanjangan sesi selama attempt berjalan. |
| K5 | **Attempt yang ditinggalkan tidak pernah ditutup/dinilai.** Penutupan kedaluwarsa hanya terjadi saat peserta berinteraksi lagi. Peserta yang menutup peramban → attempt `in_progress` selamanya, tidak dinilai, tidak masuk progress. | `QuizAttemptService::closeIfExpired` hanya dipanggil dari permintaan peserta | Perintah terjadwal (scheduler) yang menutup attempt lewat `deadline_at` + grace dan memicu penilaian. Wajib sebelum ujian nyata. |
| K6 | **`passing_score` quiz tidak pernah dipakai.** Hanya ditampilkan. Tidak ada keputusan lulus/tidak lulus; progress menganggap quiz "selesai" begitu dikumpulkan, walau skor 0. | grep `passing_score`: tidak ada pemakaian di logika | Putuskan aturan (wajib lulus untuk dianggap selesai? boleh ulang?) dan implementasikan di satu tempat (`ProgressCalculator`/service nilai). |
| K7 | **Masa akses 1 tahun memakai `enrolled_at`.** Tanggal itu berubah saat pendaftaran dipulihkan dan admin tidak punya cara memperpanjang akses satu mahasiswa. | `Enrollment::scopeWithinAccessWindow` | Kolom eksplisit `access_expires_at` (diisi saat daftar ulang), aksi "perpanjang akses" tercatat audit. |
| K8 | **Pembuatan akun massal dan identitas belum ada** (login NIM/NIP, aktivasi, impor Excel, MFA admin). Dengan ±2.000 mahasiswa pilot tidak dapat berjalan. | Login hanya email; akun dibuat satu per satu | M12 harus dikerjakan **sebelum** M9–M11. |
| K9 | **Unggahan peserta tanpa pemindaian malware**; disimpan di disk server. | D15 "direkomendasikan", belum ada | ClamAV (atau layanan setara) di jalur unggah, dan S3 privat (M14). Format Excel sudah ditolak. |

## 2. Tinggi — domain dan alur
| # | Temuan | Saran |
| :-- | :-- | :-- |
| T1 | **"Class" tidak cocok dengan bisnis.** Sistem: satu class = satu course di satu cabang. Bisnis (wawancara): *rombongan* (prodi + angkatan + cabang) mengikuti 1–5 matkul sekaligus, disiapkan admin sejak daftar ulang, tanpa memilih. Hari ini mahasiswa harus didaftarkan ke 5 class satu per satu. | Entitas **Rombongan** + **Paket matkul** (ditetapkan admin pusat) + pendaftaran otomatis (D75–D83). Beri nama istilah yang tegas: *Rombongan* (kelompok mahasiswa) vs *Kelas* (penawaran satu matkul untuk satu rombongan). |
| T2 | **Alur peserta terpecah.** Menu peserta: My Courses, Assignments, Quizzes, Grades, Progress (+ Dashboard) — padahal alur alami berpusat pada course. **Tugas tidak muncul di daftar isi Week**, hanya quiz. | Jadikan **pemutar course** pusat segalanya: materi → tugas → quiz per Week, nilai dan progress per course. Menu peserta: Beranda, Course, Nilai, Menu. |
| T3 | **Alur pengajar terpecah**: 8 menu terpisah (Enrollments, Assignments, Quizzes, Question Bank, Gradebook, Progress, My Classes…) yang semuanya meminta memilih class lagi. | **Ruang kerja per class** dengan tab (Peserta · Materi · Tugas · Quiz · Nilai · Progress). Bank soal tetap per course. |
| T4 | **Dashboard masih placeholder** (angka nol) dan tidak ada beranda peserta ("lanjutkan belajar", tenggat terdekat) padahal laporan menyebutnya halaman utama. | Beranda peserta dan pengajar ("perlu tindakan") dibuat sebelum pilot. |
| T5 | **Tidak ada kotak "perlu tindakan"** bagi pengajar/admin: join menunggu persetujuan, esai belum dinilai, tugas belum dinilai. Hari ini harus menyisir tiap halaman. | Hitungan dan tautan di beranda + notifikasi (M9) — rancang datanya sekarang. |
| T6 | **Menambah materi menurunkan persen progress** semua peserta (penyebut dinamis), termasuk yang sudah 100%. Riwayat `course_completed` tetap, tetapi tampilan persen turun. | Aturan tegas: item baru pada kelas berjalan tidak mencabut status selesai; atau versi/jadwal terbit materi. Minimal peringatan ke pengajar. |
| T7 | **Perubahan materi inti template langsung berlaku pada semua kelas yang sedang berjalan**, tanpa versi/riwayat tampilan. | Riwayat perubahan (audit sudah ada) + tanggal terbit per materi; pertimbangkan "terbitkan perubahan" eksplisit. |
| T8 | **Tidak ada alat operasional ujian**: tambah waktu, buka ulang attempt, tambah attempt satu peserta, batalkan attempt (runbook `doc/ops/03` menyebut perpanjangan waktu). | Aksi pengajar/admin tercatat audit; wajib sebelum ujian besar. |
| T9 | **Hak subjek data (UU PDP) belum ada alurnya**: permintaan akses/ekspor/penghapusan data peserta. | Prosedur + fitur ekspor data peserta; penghapusan = anonimisasi sesuai aturan tidak-hapus. |
| T10 | **Kebijakan nilai quiz tetap**: attempt terbaik. Tidak dapat diatur (terakhir/rata-rata). Penalti tugas hanya persentase tetap. | Jadikan kebijakan per quiz bila pengguna memintanya (jangan tambah sebelum ada kebutuhan — YAGNI). |

## 3. Sedang — arsitektur dan kode
| # | Temuan | Saran |
| :-- | :-- | :-- |
| S1 | **Ketergantungan antarmodul mulai saling silang**: Learning→Enrollment; Progress→Learner→Learning/Quiz; Grading→Attempt/Submission/Assignment; Submission/Attempt→Grading (untuk visibilitas nilai). Berpotensi siklus Submission↔Grading. | Tulis aturan arah dependensi (di `.agents/architecture`) dan paksa dengan **arch test Pest** (`arch()`); kontrak kecil/event untuk arah balik. |
| S2 | **`withoutGlobalScopes()` dan `select` kolom parsial pada relasi** sudah sekali menimbulkan bug otorisasi (kolom `is_template` hilang). Pola ini mudah terulang. | Aturan: Policy tidak boleh bergantung pada relasi berselect parsial (muat model utuh); daftar pemakaian `withoutGlobalScopes` ditinjau di checklist PR + arch test. |
| S3 | **Otorisasi tidak seragam**: ada di controller (`Gate::authorize`), ada di service (`find()` override pada Assignment/Quiz/Question). | Standarkan satu pola (disarankan: policy di controller, service tidak tahu pengguna) atau dokumentasikan alasannya. |
| S4 | **Biaya query**: `myCourses` membangun pemutar per class; pemutar memuat seluruh week di setiap pindah item. Cukup untuk skala kecil, belum diuji beban. | Uji beban realistis (seeder data besar) sebelum M14; cache ringkas per (class, user) bila perlu. |
| S5 | **Drift dokumen**: nama izin di matriks keamanan vs kode (`assignments.*` vs `assignment.*`), beberapa rencana berbeda dari hasil (mis. rute instructor). | Sinkronkan dokumen; satu sumber (daftar izin dibangkitkan dari `Module::abilities()`). |
| S6 | **Skor memakai `float`** untuk penjumlahan/penalti. | Kecil risikonya karena pembulatan 2 desimal; pertimbangkan integer persepuluhan/BCMath jika ada audit nilai. |
| S7 | **Siklus hidup class tidak diotomasi**: `completed` manual; status class (Open/Closed) tidak terkait semester. | Otomatisasi penutupan per akhir semester (tetap tercatat) bersama paket matkul. |
| S8 | **Bahasa antarmuka campur**: "My Courses", "Enrollments", "Question Bank" vs "Course Saya", "Nilai Saya". | Satu bahasa per kelompok pengguna (Indonesia untuk peserta/pengajar); satu kamus istilah. |
| S9 | **Tidak ada tes front-end/E2E yang tersimpan.** Verifikasi browser selama ini skrip sementara. | Smoke E2E Playwright di repo (login → join → belajar → quiz → tugas → nilai) di CI. |
| S10 | **Anggaran JS 192,8/200 KB** — hampir habis. | Pecah halaman berat, audit dependensi, dan jangan menambah pustaka ke bundle awal. |
| S11 | **Aksesibilitas dan halaman galat** (403/404/419/500 ramah pengguna) belum diaudit. | Audit manual dengan pembaca layar dan uji keyboard; halaman galat berbahasa Indonesia. |
| S12 | **Pemantauan/error tracking belum ada**; `MAIL_MAILER=log`. | Sentry/log terpusat dan surel nyata (M14/M9). |

## 4. Alur sistem yang disarankan (dijernihkan)
**A. Penyiapan (Admin Pusat)** — Organisasi & cabang → Fakultas/prodi → Tahun akademik & semester → **Course template** (materi inti per Week, bank soal, quiz penutup Week) → **Paket matkul** per prodi + semester → **Rombongan** (prodi + angkatan + cabang) → akun dosen (briefing, materi pusat) dan akun mahasiswa (impor).
**B. Daftar ulang (Admin)** — Rombongan didaftarkan → sistem membuat/menautkan kelas untuk setiap matkul paket → mahasiswa otomatis terdaftar (terkunci untuk semester yang belum mulai).
**C. Perkuliahan (Dosen)** — menambah materi lokal, tugas, quiz di kelasnya; memantau progres; menilai esai/tugas; menerbitkan nilai.
**D. Belajar (Mahasiswa)** — login → Beranda → Course → pemutar (materi → tugas → quiz per Week) → nilai terbit → progress.
**E. Setelah semester** — status berpindah, **tidak ada reset**; akses baca tetap; akses ditutup 1 tahun sejak masuk; riwayat dan nilai tidak dihapus.

Peran: *Admin Pusat* menetapkan struktur/paket/rombongan; *Admin Cabang* mengelola kelas dan peserta cabangnya; *Dosen* konten dan penilaian kelasnya; *Mahasiswa/Staff* belajar; *Atasan* melihat progress tim (belum).

## 5. Urutan kerja yang disarankan (sebelum M9–M14)
**Tahap 0 — Pengamanan cepat (hari-hari):** K1, K2 (report-only), K3, K4, K5. Murah, risiko tinggi bila ditunda.
**Tahap 1 — Pelurusan domain:** T1 (Rombongan + Paket + pendaftaran otomatis), K7 (`access_expires_at`), K6 (aturan lulus/selesai), T6 (aturan progress saat materi bertambah), tugas masuk ke daftar isi Week (T2).
**Tahap 2 — Alur dan beranda:** T2/T3/T4/T5 (menu peserta ringkas, ruang kerja per class, beranda "perlu tindakan"), T8 (alat operasional ujian), S8 (bahasa).
**Tahap 3 — Kualitas:** S1 (arch test), S9 (E2E), S4 (uji beban data besar), S5 (dokumen).
**Lalu:** M12 (identitas + impor; sebagian besar bagian dari Tahap 1) → M9 → M10/M11 → M13 → M14.

## 6. Hal yang sengaja bukan temuan
Tanpa sertifikat (keputusan pemilik); video hanya YouTube; Excel ditolak; penilaian sinkron saat submit (ringan; dapat dibungkus antrean di M14); `last accessed` tidak per pembukaan halaman; Spatie `teams` ditunda (D58).

## 7. Hasil tindak lanjut Tahap 0–2 (301 test hijau, PHPStan 0, Pint, `tsc`, build, anggaran JS 193,6/200 KB)
**Tahap 0 — pengamanan**
- **K1** `DatabaseSeeder` menolak kredensial admin bawaan di produksi (wajib `SEED_ADMIN_EMAIL` bukan contoh + `SEED_ADMIN_PASSWORD` ≥ 12 karakter) dan memaksa ganti password pada login pertama.
- **K2** Middleware `SecurityHeaders`: `nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS (produksi/https), dan **CSP mode report-only** (frame hanya YouTube) — diberlakukan penuh setelah pelanggaran ditinjau. Proxy tepercaya lewat `TRUSTED_PROXIES` (`*` atau daftar IP) dan `https` dipaksa di produksi.
- **K3** Pembatasan login per pasangan (email+IP) 5/menit, per **akun** 15/15 menit, per IP longgar 100/menit (cabang berbagi IP tidak saling mengunci); pemulihan akun dibatasi per (email+IP).
- **K4** Sesi habis saat ujian: status `expired` (tidak mengulang tanpa henti), spanduk "jawaban aman di perangkat; masuk lagi di tab baru lalu kirim ulang".
- **K5** Perintah `attempts:close-expired` (dijadwalkan **tiap menit**) menutup dan menilai attempt yang ditinggalkan. **Scheduler/cron wajib aktif di produksi** (`php artisan schedule:work` / cron `schedule:run`).
- **K6** `passing_score` dipakai: quiz **selesai = lulus** (`QuizPassing`, satu aturan); keterangan "Belum lulus"/"Menunggu penilaian"; course dinilai selesai juga setelah penilaian (event `AttemptGraded`).
- **K7** `enrollments.access_expires_at` eksplisit (terisi saat mendaftar; kosong untuk pelatihan staff), aksi **perpanjang akses** (+12 bulan, audit).
**Tahap 1 — domain**
- **T1** **Rombongan** (program studi + angkatan + cabang) + **Paket matkul** (admin pusat) + **daftar ulang otomatis** (satu aksi menyiapkan satu class per matkul paket dan mendaftarkan seluruh anggota; idempoten, tidak pernah mengeluarkan siapa pun; dosen ditetapkan kemudian).
- **T2 (sebagian)** **Tugas masuk daftar isi Week** (kolom `assignments.course_module_id`), dihitung dalam progress; selesai = dikumpulkan dan versi terbaru tidak dikembalikan.
- **T6** Status **selesai bersifat tetap** saat item baru ditambahkan; hanya persen dan penanda "n item baru" yang berubah.
**Tahap 2 — alur**
- **T2/T3** Menu diringkas: peserta = Beranda · Course Saya · Nilai Saya (tugas, quiz, progres dibuka dari Beranda/pemutar); pengajar = Beranda · Kelas Saya · Bank Soal; **ruang kerja per class** (`/admin/classes/{id}/workspace`) menjadi pintu ke peserta, materi, tugas, quiz, buku nilai, progres.
- **T4/T5** **Beranda** per peran: peserta ("lanjutkan belajar", tenggat terdekat), pengajar/admin ("perlu tindakan": join menunggu, tugas dan esai belum dinilai per class), Super Admin (ringkasan sistem).
- **T8** Alat ujian: **tambah waktu** attempt berjalan dan **jatah attempt tambahan** per peserta (audit).
- **S8** Bahasa antarmuka diseragamkan (nama menu, tabel, dialog konfirmasi; peringatan hapus kini jujur: *soft delete*, bukan "dihapus permanen").
