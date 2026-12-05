# 📈 02 — Kapasitas & Load Test

Sumber: Laporan v2.2 Bab 6 dan 8.4. **Estimasi perencanaan** — ganti dengan data nyata setelah pilot; buktikan lewat load test di staging.

## 1. Estimasi beban
| Besaran | Asumsi / rumus | Hasil |
| :--- | :--- | :--- |
| Akun direncanakan | 2.500 + cadangan 20% | 3.000 |
| Aktif harian | 70% mahasiswa di hari kuliah + dosen/admin | ±1.500/hari |
| Puncak normal (5 menit) | ±20% akun | ±500 pengguna |
| Puncak ujian (target desain) | beberapa angkatan/cabang mulai bersamaan | **1.000 peserta serentak** |
| Request normal | 500 × 1 req/20 dtk | ±25 req/dtk |
| Request ujian | autosave 30 dtk (33/dtk) + pindah soal 45 dtk (22/dtk) + lain-lain | ±60 req/dtk |
| Login massal | 1.000 login/3 menit; hash ±0,2–0,3 dtk CPU | ±5–6 login/dtk ≈ 1,5 vCPU |
| Target desain (cadangan 2×) | 2× puncak ujian | ±120 req/dtk |

## 2. Terjemahan ke sumber daya
| Sumber daya | Perhitungan | Kebutuhan |
| :--- | :--- | :--- |
| CPU aplikasi | 60 req/dtk × ±60 ms ≈ 3,6 vCPU (2× ≈ 7,2) | 8 vCPU (utilisasi ±45% di puncak) |
| PHP-FPM | 120 × 0,25 dtk = 30 aktif + cadangan | `pm.max_children` 48–64 (±70 MB/worker ≈ 4–5 GB) |
| RAM database | data aktif 2 tahun ±15–20 GB | `innodb_buffer_pool` 10–12 GB (server 16 GB) |
| Koneksi DB | worker PHP + Horizon + admin | `max_connections` ±150–200 |
| Redis | sesi 3.000 + cache + antrean | 1–2 GB |
| Bandwidth | 1.500 × ±5 MB/hari (video di luar server) | ±150–225 GB/bulan |

## 3. Proyeksi pertumbuhan data
| Data | Pertumbuhan |
| :--- | :--- |
| Log aktivitas belajar (2.000 × 40 event/hari × 200 hari × ±400 B) | ±16 juta baris ≈ 6,4 GB/tahun |
| Jawaban quiz (2.000 × 8 MK × 10 quiz × 20 soal/semester) | ±6,4 juta baris ≈ 2 GB/tahun |
| **Total database** | **±8–10 GB/tahun** |
| File tugas (2.000 × 8 MK × 6 tugas × ±2 MB) | ±190 GB/semester (±380 GB/tahun) |
| Materi PDF & gambar (template pusat dibagi 5 cabang) | ±20–50 GB (stabil) |

**Implikasi:** object storage untuk file; **kompres gambar di klien** sebelum upload; batas ukuran file (default 10 MB); **retensi** — log aktivitas diringkas/diarsipkan setelah 1 tahun, file tugas diarsipkan setelah 2 semester. *Arsip ≠ hapus: pemindahan/penghapusan data lama hanya atas persetujuan tertulis (aturan `AGENTS.md` §7).*

## 4. Strategi aplikasi (checklist kode)
1. Pekerjaan berat ke **queue** (email, notifikasi massal, penilaian otomatis, ekspor, pemrosesan file).
2. **Cache** data yang sering dibaca (katalog course, struktur lesson, izin, konfigurasi); **key menyertakan organisasi/cabang/pengguna**.
3. Query efisien: pagination di semua daftar, eager loading (`preventLazyLoading` aktif di non-produksi ✅), index komposit berawalan `organization_id`/`branch_id`.
4. **Laporan dari tabel ringkasan** (agregat terjadwal), bukan hitung ulang jutaan baris.
5. **File langsung ke object storage** (presigned upload); unduhan signed URL.
6. **Rate limit per akun, bukan per IP** (cabang berbagi IP publik/NAT) + whitelist IP cabang.

## 5. Load test (staging, Grafana k6, data uji — bukan data asli)
| Skenario | Simulasi | Kriteria lulus |
| :--- | :--- | :--- |
| Baseline | 100 VU, alur normal | p95 < 300 ms, error < 0,1% |
| Puncak normal | 500: login, dashboard, buka materi | p95 < 500 ms, error < 0,5% |
| Login massal | 1.000 login/3 menit | tanpa timeout; CPU < 85% |
| Ujian serentak | 1.000 peserta mulai quiz, autosave 30 dtk selama 60 menit | autosave p95 < 300 ms; **nol jawaban hilang/duplikat** |
| Burst pengumpulan | 800 submit tugas/10 menit menjelang tenggat | semua file tersimpan; antrean pulih < 5 menit |
| Soak | 300 pengguna 4 jam | tanpa kebocoran memori; queue stabil |
| **Failover** | matikan satu server aplikasi saat load test | LMS tetap dapat diakses tanpa error |
