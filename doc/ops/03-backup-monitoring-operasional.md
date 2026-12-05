# 🛟 03 — Backup, Pemulihan, Monitoring, Operasional

Sumber: Laporan v2.2 Bab 11 dan 7.6. Melengkapi `doc/security/08-PDP-COMPLIANCE-OPS.md`.

| Area | Rekomendasi |
| :--- | :--- |
| Backup database | Dump **harian terenkripsi** + **binlog** untuk pemulihan per titik waktu; disimpan di object storage **akun/lokasi berbeda** |
| Backup file | **Versioning** di object storage; jangan hanya mengandalkan snapshot VPS |
| Uji restore | **Bulanan** selama 3 bulan pertama, lalu per kuartal; hasil dicatat. Restore diuji ke database **terpisah** (bukan menimpa database aktif) |
| Target pemulihan | **RPO ≤ 1 jam** (dengan binlog), **RTO ≤ 4 jam** — disepakati dengan manajemen |
| Monitoring | Uptime per 1 menit, error tracking (Sentry), Laravel Pulse, Horizon; alert: CPU > 80% (10 menit), disk > 75%, antrean tertunda > 60 dtk, job gagal, SSL hampir habis |
| Deploy | CI: test → build image → staging → deploy bergiliran ke 2 server + rencana rollback |
| Pemeliharaan | Patch OS & dependency bulanan; review akses admin per kuartal; upgrade Laravel tahunan |
| Dukungan | Helpdesk per cabang/unit, FAQ, admin cabang sebagai lini pertama |

## Aturan repo yang tetap berlaku
- `php artisan db:backup` membuat & memeriksa cadangan, lalu **hanya melaporkan** cadangan lama; **penghapusan cadangan menunggu izin tertulis** (D5). Kebijakan retensi diputuskan pemilik sistem.
- Enkripsi cadangan dan pengiriman ke object storage dikerjakan di M14 (saat ini cadangan lokal; `BACKUP_OFFSITE_DISK` kosong).
- Target **RPO ≤ 1 jam** membutuhkan binlog aktif di MySQL produksi (bukan hanya dump harian).

## Operasional ujian (runbook, Laporan §8.3)
| Langkah | Penjelasan |
| :--- | :--- |
| Jadwal bergelombang | Mulai per cabang dengan selisih 10–15 menit |
| Login lebih awal | Login 15 menit sebelum ujian; sesi cukup panjang |
| **Pembekuan rilis** | Tidak ada deploy/migrasi **48 jam** sebelum periode ujian besar |
| Jaringan cabang | Bandwidth & Wi-Fi tiap cabang ikut diuji (sering bottleneck di jaringan kampus) |
| Runbook | PIC teknis siaga, prosedur perpanjangan waktu, kanal komunikasi gangguan |

## Risiko operasional
Bus factor (1–2 developer) → dokumentasi arsitektur & runbook, code review, akses darurat terdokumentasi. Framework/PHP kedaluwarsa (Laravel 13 security fix sampai ±Q1 2028 menurut laporan) → jadwal upgrade tahunan, tidak tertinggal lebih dari satu versi mayor.


## Tambahan Tahap 0 (13 Nov 2026)
- **Scheduler wajib aktif** (cron `* * * * * php artisan schedule:run`): menjalankan `attempts:close-expired` (tiap menit; tanpa ini attempt ujian yang ditinggalkan tidak pernah dinilai), cadangan harian, dan detak kesehatan.
- **Env produksi wajib:** `SEED_ADMIN_EMAIL` (bukan contoh), `SEED_ADMIN_PASSWORD` (≥ 12 karakter) sebelum `db:seed`; `TRUSTED_PROXIES` (`*` atau IP proxy/Cloudflare/LB); `APP_ENV=production` (memaksa https + HSTS).
- **CSP masih report-only:** pantau pelanggaran (laporan peramban/log) sebelum mengubah `Content-Security-Policy-Report-Only` menjadi `Content-Security-Policy`.
