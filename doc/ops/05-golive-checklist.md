# ✅ 05 — Checklist Go-Live & Data Audit Server

Sumber: Laporan v2.2 Lampiran A dan B. Dipakai sebelum pilot dan sebelum tiap gelombang rollout.

## Checklist Go-Live
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS paksa, security headers aktif
- [ ] Document root = folder `public`; `.env` dan `.git` tidak dapat diakses
- [ ] Container aplikasi, Horizon, scheduler, MySQL, dan Redis berjalan dengan **restart otomatis**; health check load balancer aktif
- [ ] File tugas di **object storage privat** dengan signed URL
- [ ] **Test akses negatif lintas cabang/unit lulus di pipeline CI**
- [ ] **MFA aktif untuk seluruh admin**
- [ ] Backup otomatis berjalan dan **uji restore terakhir berhasil**
- [ ] Monitoring & alert terhubung ke PIC teknis
- [ ] **Load test skenario ujian serentak lulus di staging**
- [ ] **Uji failover lulus**: satu server aplikasi dimatikan saat load test, LMS tetap dapat diakses tanpa error
- [ ] Halaman peserta lulus uji di Android kelas bawah dan iPhone
- [ ] Kebijakan privasi tayang; **PPDP ditunjuk**; prosedur insiden **3 × 24 jam** terdokumentasi
- [ ] Runbook ujian dan kontak darurat dibagikan ke admin cabang
- [ ] Kredensial seeder (`SEED_ADMIN_*`, `SEED_DEMO_PASSWORD`) diganti/dinonaktifkan; seeder demo tidak berjalan di produksi
- [ ] `composer audit` dan `npm audit`: 0 kerentanan kritis

## Data untuk audit server aktual (Lampiran A)
| Data | Informasi |
| :--- | :--- |
| Provider & paket | Nama/versi paket, region/data center, tanggal perpanjangan |
| Compute & storage | vCPU, RAM, kapasitas & pemakaian disk, I/O |
| Runtime | OS, versi PHP CLI & FPM, web server, versi Laravel & MySQL |
| Database | Ukuran saat ini, tabel terbesar, jadwal backup |
| Queue & cron | Cara job dijalankan, rata-rata jeda notifikasi, job gagal |
| File | Lokasi upload, total ukuran, batas upload |
| Trafik | Pengguna terdaftar, aktif harian, puncak serentak |
| Operasional | Monitoring, PIC, prosedur deploy & rollback, hasil uji restore terakhir |

## Pola go-live bertahap
Pilot **1 cabang + 1 unit bisnis** selama satu siklus pembelajaran (4–6 minggu) → rollout cabang 2–5 dan unit lain bergelombang setelah **load test dan uji failover lulus**. Tidak ada insiden kritis dan umpan balik pilot ditindaklanjuti sebelum gelombang berikutnya.
