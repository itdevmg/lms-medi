# M11 (Phase 11): Dashboard & Finalization

**Status:** 📋 Direncanakan (paling akhir)

## 1. Tujuan
Dashboard per role, pengujian integrasi, perapian UI, review keamanan & performa.

## 2. Ruang Lingkup / Modul
- `Dashboard`: Super Admin, Admin Pusat, Admin Cabang, Instructor, Student
- Integration test, UI refinement, security review, performance review

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- Tanpa tabel baru

## 4. Permission
- `dashboard.view` (data per peran diambil sesuai role)

## 5. Skenario Test Minimum
- [ ] Metrik hanya data yang berhak dilihat peran
- [ ] `04-SECURITY-CHECKLIST.md` seluruhnya terpenuhi
- [ ] `composer audit` / `npm audit` bersih
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- Seeder gabungan untuk demo (local only)
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Detail Rancangan
**Dashboard per peran (dibangun paling akhir)**
- Super Admin: total pengguna, course published, class aktif, enrollment aktif, submission menunggu, kesehatan sistem.
- Instructor: class saya, submission menunggu penilaian, deadline terdekat, progress ringkas.
- Student: course diikuti, tugas/quiz mendatang, nilai terbaru, progress.
- Admin Pusat/Admin Cabang: ringkasan kelas, rombongan, dan antrean tindakan sesuai cakupan.

**Finalisasi**
- Integration test alur utama (buat course → class → enroll → belajar → submit → nilai → progress).
- UI refinement (empty/loading/error states, responsif).
- Security review: seluruh `doc/security/04-SECURITY-CHECKLIST.md`.
- Performance review: N+1, index, caching seperlunya.
- Backup & restore diuji; `composer audit` / `npm audit` bersih.

**Service**: `DashboardService` per peran (CQS: query murni).

> Dashboard hanya menampilkan data sesuai hak peran.

## 9. Penyesuaian Laporan Kajian v2.2
- Dashboard per peran sesuai laporan: **peserta** (kartu "lanjutkan belajar", tenggat terdekat, bottom navigation), **admin cabang/unit**, **atasan**, **pimpinan**.
- Finalisasi mengikuti **Bab 8.4 (load test)**, **Bab 9 (mobile: uji Android kelas bawah & iPhone)**, dan **Lampiran B (checklist go-live)** — `doc/ops/05-golive-checklist.md`.
- Ukur anggaran performa halaman peserta: JS awal < 200 KB gz, LCP < 2,5 dtk, INP < 200 ms.

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
