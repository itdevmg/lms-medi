# M14: Infrastruktur Produksi & Hardening

**Status:** 📋 Direncanakan (paralel dengan M2b–M11; gerbang sebelum pilot)

## 1. Tujuan
Menyiapkan fondasi produksi sesuai Laporan v2.2 Bab 5–8 dan 11: arsitektur **hybrid high availability**, performa untuk ujian serentak, backup teruji, dan monitoring. Detail operasional ada di `doc/ops/`.

## 2. Ruang Lingkup (sisi aplikasi/repo)
- **Docker**: image PHP 8.4-FPM + Nginx (atau FrankenPHP), OPcache, `config:cache/route:cache/view:cache` saat build; container Horizon & scheduler; `docker-compose` untuk server aplikasi & database.
- **Redis**: `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` = redis; **Laravel Horizon** dengan antrean `critical, default, notifications, reports, files`.
- **Object storage S3**: disk S3 ke Biznet Gio NEO (bucket privat) menggantikan disk `local` untuk materi/submission/thumbnail; **presigned upload** dan **signed URL** unduhan berbatas waktu; tidak ada file pengguna di disk server aplikasi.
- **Scheduler `onOneServer`** (sudah dipakai `db:backup`), health check `/up` untuk load balancer.
- **Backup**: harian terenkripsi + binlog ke object storage akun berbeda; **tidak menghapus cadangan lama tanpa izin** (D5 tetap).
- **CI/CD (GitHub Actions)**: test → `pint`/`phpstan`/`tsc` → `composer audit`/`npm audit` → build image → staging → deploy **bergiliran** App 1 lalu App 2 dengan rencana rollback.
- **Monitoring**: uptime per 1 menit, Sentry/error tracking, Laravel Pulse, Horizon; alert CPU > 80% (10 menit), disk > 75%, antrean tertunda > 60 detik, job gagal, SSL hampir habis.
- **Hardening**: `APP_DEBUG=false`, HTTPS paksa, security headers, `.env`/`.git` tidak terakses, firewall (hanya 80/443 di load balancer), SSH key, fail2ban, update keamanan otomatis, MySQL/Redis hanya dari server aplikasi (WireGuard bila tidak ada jaringan privat).

## 3. Tabel
Tidak ada tabel domain baru. Konfigurasi: `config/filesystems.php` (disk S3), `config/queue.php`, `config/horizon.php`.

## 4. Skenario Test / Uji
- [ ] **Uji failover**: satu server aplikasi dimatikan saat load test — LMS tetap dapat diakses tanpa error.
- [ ] **Load test (k6)** di staging: kriteria Bab 8.4 (`doc/ops/02-kapasitas-load-test.md`).
- [ ] **Uji restore** terjadwal (bulanan 3 bulan pertama, lalu per kuartal); hasil dicatat.
- [ ] Unggahan lewat presigned URL tersimpan di bucket privat; URL kedaluwarsa tidak dapat dipakai; objek tidak terakses publik.
- [ ] Test otomatis tetap berjalan di MySQL `lms_test` (CI memakai service MySQL, bukan SQLite).

## 5. Keamanan
`doc/security/03` (lapisan jaringan & edge), `06` (S3), `08` (backup/PDP), `doc/ops/05-golive-checklist.md`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
