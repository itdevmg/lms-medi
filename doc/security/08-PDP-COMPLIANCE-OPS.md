# 🔏 08 — KEPATUHAN UU PDP & OPERASIONAL

## 1. Inventaris Data Pribadi
| Data | Lokasi | Sensitivitas | Catatan |
| :--- | :--- | :---: | :--- |
| Nama, email | `users` | Sedang | Email unik; soft delete |
| NIM / NIP / nomor identitas | `student_profiles`, `instructor_profiles` | Tinggi | Dipisah dari `users`; hanya yang berhak |
| Password | `users.password` | Kritis | Hash Bcrypt; tidak pernah di log |
| Submission, jawaban quiz | `assignment_submissions`, `quiz_answers` | Tinggi | Hanya pemilik + instructor class |
| Nilai, feedback | `grades`, `grade_histories` | Tinggi | Dipublikasikan sebelum terlihat peserta |
| Jejak aktivitas | `activity_logs` | Sedang | Tanpa nilai sensitif mentah |

## 2. Prinsip
- **Minimisasi:** kumpulkan hanya data yang dibutuhkan fitur.
- **Pembatasan akses:** RBAC + kepemilikan (lihat `05-ROLE-PERMISSION-MATRIX.md`).
- **Retensi:** riwayat pembelajaran dipertahankan (kebutuhan akademik); penghapusan akun = soft delete, riwayat tidak dirusak. Kebijakan anonimisasi/retensi diputuskan pemilik sistem sebelum produksi.
- **Hak subjek data:** akses/koreksi lewat profil pengguna; permintaan penghapusan ditangani manual oleh Super Admin **dengan persetujuan tertulis** (bukan penghapusan otomatis).
- **Audit:** `activity_logs` mencatat pelaku, objek, perubahan, dan IP.

## 3. Backup & Pemulihan
- `php artisan db:backup` dijadwalkan harian (02:00); hasil ke `storage/app/private/backups/lms-YYYYMMDD-HHMMSS.sql.gz`, diperiksa keutuhannya. Salinan di luar server (`BACKUP_OFFSITE_DISK`) direkomendasikan.
- **Perintah backup tidak pernah menghapus cadangan lama.** Cadangan lebih tua dari `--report-after` hari hanya dilaporkan; **penghapusannya menunggu izin tertulis pemilik sistem** (sebutkan path dan alasannya).
- Uji restore minimal sekali per kuartal ke database terpisah (bukan menimpa database aktif).
- Storage privat (materi/submission) ikut dicadangkan.

## 4. Pemantauan
- `GET /up` (health bawaan) dan modul `Health` memantau scheduler, antrean, dan umur backup.
- Alarm saat backup lebih tua dari ambang atau queue macet.
- Log harian (`LOG_STACK=daily`, `LOG_DAILY_DAYS=14`) tanpa data sensitif.

## 5. Penanganan Insiden
1. Isolasi (nonaktifkan akun/sesi terdampak; invalidasi sesi).
2. Pertahankan bukti (jangan hapus log/berkas).
3. Analisis lewat `activity_logs`.
4. Pulihkan dari backup bila perlu — **hanya dengan persetujuan tertulis pemilik sistem**.
5. Pemberitahuan sesuai ketentuan UU PDP.

## 6. Lingkungan
| Lingkungan | Catatan |
| :--- | :--- |
| Local | MySQL (XAMPP/Homebrew), seeder demo, `APP_DEBUG=true` |
| Staging | Data samar/seeder, kredensial berbeda |
| Production | `APP_DEBUG=false`, HTTPS, `SESSION_SECURE_COOKIE=true`, user DB least-privilege, kredensial seeder diganti |

## 7. Penyesuaian Laporan Kajian v2.2 (Bab 10.2 & 11)
Sumber: Laporan Kajian Teknis LMS v2.2 (12 Nov 2026) — lihat `doc/plan/LAPORAN-V2.2.md`. *Ringkasan teknis, bukan nasihat hukum — konfirmasikan dengan penasihat hukum perusahaan.*
- **Dasar hukum menurut laporan:** UU No. 27 Tahun 2022 (PDP) berlaku penuh sejak 17 Oktober 2024; aturan pelaksana melalui **PP No. 33 Tahun 2026** (16 Juli 2026). **MEDI GROUP berperan sebagai pengendali data.**
- **Yang perlu disiapkan:** kebijakan privasi & **persetujuan pengguna saat aktivasi akun**; **penunjukan PPDP**; prosedur insiden — pemberitahuan tertulis **paling lambat 3 × 24 jam** kepada subjek data dan lembaga; klasifikasi data, pembatasan akses nilai dan data karyawan, **jadwal retensi dan penghapusan** (D36/D53); mengumpulkan **hanya data yang dibutuhkan** — **data kepegawaian sensitif (gaji, dokumen pribadi) tidak disimpan di LMS**.
- **Lokasi data:** file di **Indonesia** (NEO Object Storage) — menyederhanakan kepatuhan; tagihan Rupiah.
- **Backup & pemulihan:** harian terenkripsi + binlog ke akun/lokasi berbeda; uji restore bulanan (3 bulan pertama) lalu per kuartal; **RPO ≤ 1 jam, RTO ≤ 4 jam** (disepakati manajemen) — detail `doc/ops/03`. *Cadangan lama tidak dihapus tanpa izin tertulis (D5).*
- **Monitoring:** uptime 1 menit, Sentry, Pulse, Horizon; alert CPU > 80% (10 menit), disk > 75%, antrean tertunda > 60 dtk, job gagal, SSL hampir habis.
- **Lingkungan:** Local (MySQL lokal, seeder demo) · **Staging** (KVM 2; data uji; load test & failover) · **Production** (4 VPS + NEO; `APP_DEBUG=false`; HTTPS; seeder demo tidak berjalan; kredensial seeder diganti).
