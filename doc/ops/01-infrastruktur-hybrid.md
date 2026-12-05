# 🏗️ 01 — Infrastruktur Produksi (Hybrid High Availability)

Sumber: Laporan Kajian Teknis LMS v2.2, Bab 4, 5, 7. Semua harga/angka adalah estimasi perencanaan; cek ulang saat checkout.

## 1. Mengapa bukan managed cloud hosting
Managed cloud cukup untuk **pilot** (1 cabang + 1 unit, ±300–500 pengguna) dan demo, tetapi tidak untuk produksi 2.000+ mahasiswa: tanpa Redis, tanpa worker permanen (queue via cron per menit), batas database 6–15 GB (proyeksi ±8–10 GB/tahun), I/O dibatasi, file tugas berbagi disk dengan aplikasi (±190 GB/semester). **Siapkan VPS produksi sebelum rollout ke cabang kedua.**

## 2. Arsitektur
```text
Mahasiswa 5 cabang, dosen, admin
        │
   Cloudflare (DNS, SSL, CDN, WAF dasar)
        │
  VPS Load Balancer (KVM 1)  ── Traefik/HAProxy, health check /up
        │ dibagi bergantian
 ┌──────┴───────┐
App 1 (KVM 8)   App 2 (KVM 8)     PHP-FPM + Nginx (atau FrankenPHP), Horizon; scheduler hanya di satu server
 └──────┬───────┘                          │
   koneksi privat (WireGuard)              └──► Biznet Gio NEO Object Storage (S3, bucket privat)
        │                                            ▲
  VPS Database (KVM 4)  ── MySQL 8.4 + Redis 7 ──────┘ backup harian
```
| Peran | Paket | Spesifikasi | Isi |
| :--- | :--- | :--- | :--- |
| Load balancer | Hostinger KVM 1 | 1 vCPU / 4 GB / 50 GB | Traefik/HAProxy, terminasi SSL, health check `/up` |
| Server aplikasi 1 & 2 | Hostinger KVM 8 ×2 | 8 vCPU / 32 GB / 400 GB | PHP-FPM + Nginx, Horizon; scheduler (`onOneServer`) |
| Database | Hostinger KVM 4 | 4 vCPU / 16 GB / 200 GB | MySQL 8.4 + Redis 7, volume persisten, tidak terbuka ke internet |
| Object storage | Biznet Gio NEO (Single Region) | ±500 GB akhir tahun 1 | Bucket privat: gambar, tugas, materi, backup (driver S3 Laravel) |
| Staging (disarankan) | Hostinger KVM 2 | 2 vCPU / 8 GB / 100 GB | Salinan stack: uji rilis, load test, uji failover |

## 3. Syarat dua server aplikasi saling menggantikan tanpa down
- Sesi, cache, antrean di **Redis** (server database), bukan di server aplikasi.
- **Semua file pengguna di object storage**; tidak ada file pengguna di disk server aplikasi.
- **Scheduler hanya di satu server** (`onOneServer`) agar tugas terjadwal tidak dobel.
- **Deploy bergiliran**: App 1 diperbarui & dicek dulu, lalu App 2.
- Image Docker di-build di **CI** (GitHub Actions), bukan di server produksi.

## 4. Konfigurasi perangkat lunak
| Komponen | Pengaturan |
| :--- | :--- |
| OS | Ubuntu Server 24.04 LTS + Docker Engine & Compose |
| Container | Docker Manager hPanel untuk memantau/log/restart; deploy utama via CI |
| Aplikasi | PHP 8.4-FPM, OPcache, `config:cache`, `route:cache`, `view:cache` saat build image |
| Antrean | Laravel Horizon; antrean `critical`, `default`, `notifications`, `reports`, `files` |
| Database | MySQL 8.4 LTS, slow query log (> 500 ms), binlog untuk pemulihan per titik waktu; index komposit berawalan `organization_id`/`branch_id` |
| Jaringan antar-VPS | Jaringan privat bila ada; bila tidak, WireGuard — MySQL & Redis hanya menerima koneksi dari server aplikasi |
| File | Driver S3 → NEO Object Storage; upload via presigned URL, unduhan via signed URL berbatas waktu |
| Deploy | GitHub Actions: test → build image → registry → staging → deploy App 1 lalu App 2, dengan rencana rollback |
| Keamanan server | Firewall (hanya 80/443 di LB; aplikasi & DB tertutup dari internet), SSH key, fail2ban, update keamanan otomatis |
| Video | YouTube unlisted / layanan streaming; **tidak pernah dari server aplikasi** |
| Email | Layanan email transaksional (SPF, DKIM, DMARC); sendmail hosting tidak cocok untuk ribuan notifikasi |

## 5. Biaya tahun pertama (estimasi, Rupiah)
| Skenario | Total 12 bulan |
| :--- | :---: |
| 4 VPS + storage + email + cadangan 10% | ±Rp23,0 juta |
| + staging (disarankan) | **±Rp25,4 juta** |
| Batas atas 4 VPS (harga perpanjangan) | ±Rp35,7 juta |
| Batas atas + staging | ±Rp38,7 juta |
Rekomendasi pengajuan **±Rp39 juta/tahun**; tahun kedua ±Rp40–45 juta (harga perpanjangan + data storage ±500–900 GB). Harga 12 bulan KVM 1/4/8 diestimasi dengan selisih ±19% di atas harga 24 bulan (tidak tercantum di sumber).

## 6. Mengapa NEO Object Storage (bukan Cloudflare R2)
Data file tugas, dan foto adalah **data pribadi**; menyimpannya di **Indonesia** dengan tagihan **Rupiah** menyederhanakan kepatuhan UU PDP dan pengadaan. Selisih biaya ±Rp4–5 juta/tahun untuk 500 GB dinilai kecil dibanding total anggaran.

## 7. Hal yang perlu diwaspadai
- **Load balancer = titik tunggal.** Tidak menyimpan data; konfigurasi di **Git** agar bisa dibuat ulang < 30 menit. Opsi: Cloudflare Load Balancing (±USD 5/bulan).
- **Database = titik tunggal.** Backup harian + binlog ke object storage; uji restore rutin; replika dipertimbangkan setelah pemakaian stabil.
- **Pembatasan CPU (CPU credits)** pada beban tinggi berkepanjangan: pantau saat ujian, siapkan rencana upgrade.
- **VPS self-managed:** update OS, Docker, keamanan, dan backup aplikasi tanggung jawab tim IT.
- **Dua provider, dua akun:** akses hPanel & Portal Biznet didokumentasikan, akun perusahaan, MFA.
- **Harga promo berakhir:** anggaran tahun kedua pakai harga perpanjangan.

## 8. Konfirmasi yang masih terbuka
- [ ] Hostinger: harga kontrak 12 bulan KVM 1/4/8 (lokasi Indonesia).
- [ ] Hostinger: jaringan privat antar-VPS tersedia? (jika tidak: WireGuard)
- [ ] Hostinger: kebijakan pembatasan CPU (CPU credits).
- [ ] Biznet Gio: harga NEO sudah termasuk PPN? Skema tagihan (prabayar/pascabayar)?
