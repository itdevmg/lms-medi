# 📄 Penyelarasan dengan Laporan Kajian Teknis LMS v2.2

> **Pembaruan ruang lingkup 23 Nov 2026 (mengesampingkan bagian onboarding staff pada laporan ini):** sistem ini **khusus kampus Mediterranean Bali** — mahasiswa, instruktur/dosen, admin cabang/pusat, dan pihak kampus lainnya. **Onboarding staff (MEDI GROUP, PT Las Olas, E-Work, LSP, Mediterranean Corporate) tidak termasuk**: peran staff/trainer/atasan/admin unit, konteks course "Staff Training", dan M13 dibatalkan. Mahasiswa **tidak memasukkan kode apa pun**: course disediakan otomatis sesuai program studi (rombongan + paket matkul). Lihat D92–D93 di `doc/plan/DECISIONS.md`.


Sumber: **Laporan Kajian Teknis dan Kesiapan Infrastruktur LMS — Kampus Mediterranean Bali (5 Cabang) & Staff Onboarding MEDI GROUP, Versi 2.2, 12 November 2026**.
Dokumen ini merangkum isi laporan yang menjadi **acuan kebutuhan** (bersama `Project Audit & Phase 1 Planning.md`) dan memetakannya ke modul kode, milestone, serta **kesenjangan** terhadap implementasi saat ini. Bila laporan v2.2 bertentangan dengan PRD awal, **laporan v2.2 yang lebih baru berlaku** (D26 di `DECISIONS.md`).

> Semua angka kapasitas dan biaya di laporan adalah **estimasi perencanaan** yang wajib divalidasi (load test, uji failover) sebelum go-live. Bagian hukum (UU PDP/PP) adalah ringkasan teknis dari laporan, bukan nasihat hukum.

## 1. Dua Domain Pengguna
| Domain | Organisasi | Pengguna | Tujuan |
| :--- | :--- | :--- | :--- |
| **Akademik** | Kampus Mediterranean Bali — **5 cabang** | Mahasiswa (±2.000), dosen/instruktur, admin akademik cabang, admin pusat | Materi, tugas, quiz/ujian, nilai, progress per kelas/cabang |
| **Staff Onboarding** | PT Las Olas Indonesia, E-Work Indonesia, MEDI GROUP, LSP Pariwisata Bali | Staff baru, HR/admin unit, atasan langsung, trainer | Orientasi, SOP wajib, acknowledgement kebijakan, evaluasi pemahaman |

- **LSP Pariwisata Bali: hanya onboarding staff baru.** Sertifikasi kompetensi (asesmen, asesor, uji kompetensi, sertifikat BNSP) **di luar cakupan** dan tidak boleh tercampur dengan modul LMS.
- Satu mesin belajar bersama (konten, quiz, tugas, progress, notifikasi); **data, hak akses, dan laporan dipisah per organisasi dan cabang sejak hari pertama**.
- Asumsi akun: mahasiswa 2.000; staff onboarding ±300/tahun; dosen/trainer ±120; admin/HR/atasan ±80 → ±2.500 akun, **direncanakan 3.000** (perlu konfirmasi).

## 2. Di Luar Cakupan (agar tidak membengkak)
SIAKAD (KRS, transkrip resmi, keuangan, PMB — LMS hanya menyimpan nilai pembelajaran) · absensi/timesheet/penjadwalan/penggajian/kepegawaian · **integrasi dengan sistem lain** (data mahasiswa/staff cukup **impor Excel**) · sertifikasi LSP & rekrutmen/deployment Las Olas · live class/video conference (cukup **tautan Meet/Zoom dari lesson**).

## 3. Peran (melekat pada konteks organisasi/cabang, bukan global)

> **Diperbarui (Des 2026, D94–D97):** peran yang berlaku kini hanya **Super Admin, Admin Pusat, Admin Cabang, Instruktur, Mahasiswa**. Baris Admin Unit/HR, Trainer, Atasan, dan Staff baru pada tabel di bawah dibatalkan (arsip laporan).
| Peran | Cakupan data | Kemampuan utama |
| :--- | :--- | :--- |
| Super Admin (pusat) | Seluruh organisasi — akses tercatat di audit log | Konfigurasi organisasi/cabang, role, template course pusat, laporan konsolidasi |
| Admin Cabang | Satu cabang Mediterranean Bali | Kelola mahasiswa, kelas, dosen, enrollment, laporan cabang |
| Admin Unit / HR | Satu unit bisnis | Import staff baru, tetapkan learning path, pantau penyelesaian |
| Dosen / Instruktur | Kelas yang diampu | Materi, tugas, quiz; menilai; feedback |
| Trainer | Program onboarding yang ditugaskan | Materi onboarding, evaluasi pemahaman |
| Atasan langsung | Staff di timnya (baca saja) | Pantau progress, (sign-off — lihat catatan §5) |
| Mahasiswa | Data dirinya sendiri | Belajar, quiz/tugas, nilai, progress |
| Staff baru | Data dirinya sendiri | Learning path, baca & setujui SOP, evaluasi |

Satu orang dapat memiliki beberapa peran (mis. staff MEDI GROUP yang mengajar di satu cabang) → **Spatie laravel-permission mode `teams`** (peran per konteks) dipakai, bukan dibangun dari nol.

## 4. 12 Modul MVP → Pemetaan ke Kode & Milestone
| # | Modul MVP (laporan) | Fitur kunci menurut laporan | Modul kode / Milestone | Status |
| :-: | :--- | :--- | :--- | :---: |
| 1 | Identitas & Akses | Login **email/NIM/NIP**, reset password, role per organisasi/cabang, **MFA admin**, kebijakan password | `Auth`, `Role`, `Profile` (M0–M1) + **M2b**, **M12** | 🟡 Sebagian |
| 2 | Organisasi & Cabang | 5 organisasi, **5 cabang**, departemen, **jabatan** | `Organization` (M2) + **M2b** | ✅ (struktur & CRUD; data nyata diisi) |
| 3 | Pengguna & Import | **Import Excel**, aktivasi akun, **approval akun**, nonaktifkan | `User` (M0–M1) + **M12** | 🟡 Sebagian |
| 4 | Course & Konten | Course → Lesson → blok konten; **template course pusat** dipakai 5 cabang | `Course`, `Learning` (M3–M4) + **M4b** | ✅ (sisi pengelola; akses peserta M5) |
| 5 | Kelas & Enrollment | Kelas per cabang/angkatan, **kode join**, enroll massal, approval join | `ClassRoom` (M3) + **M5** | ✅ Kode join, approval, enroll massal (daftar pengguna; impor Excel menunggu M12) |
| 6 | Quiz & Asesmen | Bank soal, PG/B-S/isian/essay, **acak soal & opsi, timer server, autosave, batas attempt** | **M6** | ✅ |
| 7 | Tugas & Submission | Upload file/teks/tautan, tenggat & keterlambatan, feedback, resubmit opsional | **M6** | ✅ |
| 8 | Nilai & Progress | Gradebook, persentase penyelesaian, riwayat, **export Excel** | **M7**, **M8** | ✅ |
| 9 | Onboarding Staff | Learning path per unit/jabatan, **tenggat relatif tanggal masuk**, **acknowledgement SOP**, checklist, pengingat | ~~M13~~ | ❌ Dibatalkan (D92–D93) |
| 10 | Pengumuman & Notifikasi | Per kelas/cabang/unit; in-app + email | **M9** | 📋 |
| 11 | Laporan & Dashboard | Per cabang/unit/course; dashboard pimpinan | **M10**, **M11** | 📋 |
| 12 | Audit Log | Perubahan nilai, akses lintas cabang, perubahan role, login admin | `Audit` (M0) + akses lintas cabang (M2b) | 🟡 Sebagian (nilai M7, login admin M12) |

**Ditunda sampai MVP stabil:** versi/riwayat materi, bukti penyelesaian onboarding (PDF), sign-off atasan, SSO, notifikasi WhatsApp, analitik lanjutan, integrasi sistem lain.

## 5. Catatan & Pertanyaan Terbuka dari Laporan
- **Sign-off atasan** tercantum sebagai kemampuan peran Atasan (§3.1/§3.3 laporan) **sekaligus** ditunda (§3.2 laporan). Perlu klarifikasi sebelum M13: apakah sign-off masuk MVP atau cukup pantau progress.
- **MFA:** MVP menyebut "MFA untuk admin"; register risiko menyebut "MFA admin & dosen". Disarankan admin wajib, dosen dianjurkan/wajib — putuskan sebelum pilot.
- **Keputusan manajemen** yang masih menunggu: angka pasti staff/dosen/admin; jadwal & ukuran ujian terbesar; pilot (cabang & unit); struktur admin pusat/cabang/unit; kebijakan onboarding per unit (materi wajib, tenggat, sign-off); retensi nilai & file tugas, PPDP; target uptime/RPO/RTO; persetujuan anggaran (±Rp39 juta/tahun pengajuan; estimasi nyata ±Rp25,4 juta).

## 6. Alur Onboarding Staff (arsip — dibatalkan, D92–D93)
1. HR unit membuat/mengimpor akun staff beserta unit, departemen, jabatan, **tanggal mulai kerja**.
2. Sistem **otomatis menugaskan learning path** sesuai unit & jabatan (mis. "Onboarding Umum MEDI GROUP" + "SOP Deployment Las Olas").
3. **Tenggat relatif** dari tanggal mulai (mis. materi wajib H+7, evaluasi H+14, selesai penuh H+30).
4. Staff belajar, mengerjakan evaluasi, menekan **"Saya telah membaca dan memahami"** pada SOP/kebijakan — tercatat dengan **versi dokumen dan waktu**.
5. **Pengingat otomatis H-2** sebelum tenggat; atasan & HR menerima daftar yang terlambat.
6. Atasan dan admin unit melihat progress tim dan daftar terlambat.

## 7. Model Konten untuk Lima Cabang
Pola **"konten bersama, kelas terpisah"**: kurikulum/materi disusun **sekali sebagai template di pusat**; tiap cabang membuat kelas yang memakai template itu. Dosen cabang boleh menambah materi lokal; perbaikan materi inti cukup sekali di pusat (menghindari lima salinan yang menyimpang dan menghemat storage). → **M4b**.

## 8. Kesenjangan Implementasi Saat Ini vs Laporan
| Area | Laporan v2.2 | Implementasi saat ini (M0–M4) | Tindakan |
| :--- | :--- | :--- | :--- |
| Isolasi data | Setiap tabel inti membawa `organization_id` (+ `branch_id`), global scope + Policy, **test akses negatif lintas cabang** | ✅ **M2b Tahap A:** kolom + global scope + `ScopeGuard` pada course, class, profil mahasiswa/staff (dan master per organisasi); deny-by-default; audit akses lintas cabang; 24 test akses negatif | Modul baru wajib memakai `HasAccessScope` |
| Role | Role per konteks (Spatie `teams`), 8 peran | 5 peran bawaan (`super_admin`, `admin_central`, `admin_branch`, `instructor`, `student`; D94); **cakupan data** per (organisasi, cabang) sudah terpisah; **izin masih global per peran** | **M2b Tahap B** (Spatie `teams`) menunggu persetujuan |
| Organisasi | 5 organisasi, 5 cabang, departemen, jabatan | ✅ `organizations` + `branches` + `positions` + struktur akademik; CRUD tersedia. Data demo mengikuti struktur nyata: **Mediterranean Bali (kampus) dan Mediterranean Corporate (fungsional) adalah organisasi terpisah**; 5 cabang (Denpasar, Bangli, Buleleng, Ubud, Karangasem) milik Mediterranean Bali | Daftar departemen/jabatan nyata diisi admin |
| Login | Email/NIM/NIP | Email saja | **M12** |
| Rate limit | **Per akun**, bukan per IP (NAT cabang); whitelist IP cabang | Lockout login berdasarkan email+IP **dan IP saja** (5/menit) — satu kampus bisa terkunci bersamaan | **M12** (ubah ke per-akun + whitelist IP cabang) |
| MFA | Admin (dan dosen) | Belum ada | **M12** (wajib sebelum pilot) |
| Import & aktivasi | Import Excel, aktivasi akun, approval akun | CRUD manual + reset password | **M12** |
| Course template | Template pusat dipakai 5 cabang | ✅ **M4b:** `is_template`, materi inti dilindungi, materi lokal per kelas, kelas dari template yang sama di beberapa cabang | Peserta (M5); versi materi tetap ditunda (D40) |
| Kelas | Per cabang/angkatan, kode join, enroll massal, approval join | Class per course/semester; belum ada cabang/angkatan/kode join | M2b (cabang) + **M5** |
| Penyimpanan file | **NEO Object Storage (S3, privat)**, presigned upload, signed URL, tanpa file pengguna di disk server | Disk lokal privat (`config/learning.php` → `local`) | **M14** (driver S3, presigned URL); kode sudah memakai `Storage::disk()` sehingga perpindahan disk, bukan penulisan ulang |
| Batas unggah | Default 10 MB; kompres gambar di klien (≤1.600 px) | `LEARNING_MAX_UPLOAD_KB=20480` (20 MB), tanpa kompresi klien | Sesuaikan default & tambah kompresi klien saat M6 (upload tugas) |
| Cache/sesi/queue | Redis + Horizon (antrean `critical, default, notifications, reports, files`) | Driver `database` | **M14** |
| Video | YouTube unlisted/streaming; tidak dari server aplikasi | Tautan embed host tepercaya ✅ | Selaras |
| Rich text | — | Tiptap + sanitasi server ✅ | Selaras |
| Audit log | MVP: nilai, akses lintas cabang, role, login admin | `activity_logs` aktif untuk user/role/organisasi/course/class/konten; ✅ **akses lintas cabang** (`scope.cross_branch_access`) sejak M2b; nilai menunggu M7; login admin menunggu M12 | M7, M12 |
| Backup | Harian terenkripsi + binlog ke object storage akun berbeda; uji restore | `db:backup` lokal, salinan luar server lewat `BACKUP_OFFSITE_DISK` (kosong); tanpa enkripsi/binlog; tanpa penghapusan otomatis (sesuai aturan kita) | **M14** |
| Mobile | Halaman peserta mobile-first; JS awal < 200 KB gzip; LCP < 2,5 s; INP < 200 ms; PWA | Layout berbasis sidebar desktop; **belum diukur**. Build terakhir: `app` ±115 KB gz + `authenticated-layout` ±50 KB gz + chunk halaman (editor Tiptap ±146 KB gz dimuat lazy) | Ukur per halaman peserta di M11; mobile-first untuk halaman peserta M5–M9 |
| CI/CD, Docker, staging | GitHub Actions: test → build image → staging → deploy bergiliran; staging KVM 2 | Belum ada | **M14** |
| Runtime | PHP 8.4, MySQL 8.4 LTS | Dev: PHP 8.5.12; `composer.json` `php: ^8.3`; MySQL lokal | Samakan target produksi (PHP 8.4) di image Docker |
| Zona waktu | — (Bali) | `Asia/Makassar` = WITA ✅ | Selaras |

## 9. Roadmap Laporan (Bab 12) ↔ Milestone Repo
| Tahap laporan | Fokus | Milestone repo |
| :--- | :--- | :--- |
| 0. Discovery (2 mgg) | Konfirmasi angka, struktur cabang/unit, matriks akses, materi onboarding | Keputusan manajemen (§5) — **blokir** M2b/M13 |
| 1. Fondasi (4 mgg) | Auth, role per organisasi/cabang, import pengguna, audit log, VPS + CI/CD | M0–M1 ✅ + **M2b**, **M12**, awal **M14** |
| 2. Mesin belajar (6 mgg) | Course/template, lesson, quiz, tugas, nilai, progress | M3–M4 ✅ + **M4b**, **M5–M8** |
| 3. Onboarding staff (3 mgg) | Learning path, tenggat relatif, acknowledgement, pengingat | **M13** (+ M9 pengingat) |
| 4. Laporan & mobile (3 mgg) | Dashboard, laporan, mobile | **M10–M11** |
| 5. Hardening (2 mgg) | Security review, load test, uji restore | **M14** (kriteria Bab 8.4) |
| 6. Pilot (4–6 mgg) | 1 cabang + 1 unit | Operasional — `doc/ops/05-golive-checklist.md` |
| 7. Rollout | Cabang 2–5 & unit lain bertahap | Operasional |

Durasi indikatif untuk tim 2–3 developer; berubah setelah discovery.
