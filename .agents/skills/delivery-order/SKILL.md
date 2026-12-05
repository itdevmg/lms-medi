---
name: delivery-order
description: >-
  Urutan kerja dan gerbang kualitas per milestone LMS (pilot M1, lalu M2 dst.), termasuk keputusan teknis yang harus dikunci lebih dulu.
  Panggil dengan '/delivery-order' saat merencanakan atau memulai milestone.
---

# 🚦 Delivery Order (`lms`)

## Urutan Milestone
Urutan pengerjaan yang disarankan ada di `doc/plan/README.md`: `M0–M4 ✅ → M2b (isolasi organisasi/cabang + role per konteks) → M12 → M4b → M5 → M6 → M7 → M8 → M9 → M13 → M10 → M11`, dengan **M14 (infrastruktur) paralel dan menjadi gerbang pilot**. **Dashboard paling akhir.** MVP (12 modul laporan v2.2) dulu; fitur yang ditunda/di luar cakupan tidak dikerjakan lebih awal.

## Alur per milestone
1. **Baca**: `doc/plan/mX-*.md`, `doc/plan/LAPORAN-V2.2.md`, PRD terkait, `doc/ops/` bila menyangkut performa/infrastruktur, `doc/security/` (04 bagian A/B, 05 matriks role, 06 upload, 07 penilaian bila relevan).
2. **Keputusan terbuka**: bila ada yang belum diputuskan (lihat `doc/plan/DECISIONS.md`), tanyakan ke pengguna — jangan menebak.
3. **Rencana kecil**: daftar tabel, permission, service, halaman. Validasi relasi sebelum migration.
4. **Bangun vertikal** (skill `new-module`): migration → service → policy → controller → route → frontend → seeder → test.
5. **Gerbang kualitas**: `php artisan test`, `pint --test`, `phpstan`, `tsc --noEmit`, `npm run build`.
6. **Gerbang keamanan**: checklist `doc/security/04-SECURITY-CHECKLIST.md` (A & B) + test otorisasi (skill `authorization-testing`).
7. **Dokumentasi**: perbarui status di `doc/plan/README.md` dan file milestone.
8. **Laporan ke pengguna**: apa yang selesai, yang dilewati, risiko, dan keputusan yang menunggu.

## Larangan sepanjang proses
- Menghapus apa pun (berkas, record, tabel, cadangan) tanpa izin tertulis.
- Tinker/SQL manual untuk data (pakai Seeder).
- Menjalankan test di database `lms` (harus `lms_test`).
- UI/className/ikon di Model/Service/Enum/Module/Policy.

## Catatan
Sebelum modul yang menyimpan data peserta (M5 dst.), selesaikan **M2b** (isolasi cabang): menambah `organization_id`/`branch_id` sesudah ada enrollment/nilai jauh lebih mahal. Keputusan yang menunggu manajemen ada di `doc/plan/DECISIONS.md` (D48–D57).
