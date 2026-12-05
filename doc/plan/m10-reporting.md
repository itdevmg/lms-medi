# M10 (Phase 10): Reports & Analytics

**Status:** 📋 Direncanakan

## 1. Tujuan
Laporan operasional (read-only, tanpa side-effect) dengan ekspor.

## 2. Ruang Lingkup / Modul
- `Reporting`: user, course, enrollment, progress, assignment, grade, training

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- Tanpa tabel baru (query agregat); indeks tambahan bila perlu

## 4. Permission
- `reports.view`

## 5. Skenario Test Minimum
- [ ] Laporan terbatas sesuai permission/class
- [ ] Pagination & tanpa N+1
- [ ] Ekspor tidak memuat data di luar hak akses
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- Memakai data seeder modul sebelumnya
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Detail Rancangan
**Aturan bisnis**
- Laporan read-only (CQS: tanpa side-effect); filter periode, class, course, konteks.
- Jenis: User, Course, Enrollment, Learning Progress, Assignment, Grade, Training.
- Instructor hanya class miliknya; pemegang permission `reports.view` (termasuk Super Admin).
- Pagination wajib; ekspor (CSV) dengan batas baris dan hanya data yang berhak.

**Rute/halaman**: `/admin/reports/{user|course|enrollment|progress|assignment|grade|training}` · `Report/Index` memakai `<DataTable />`.

**Service**: `*ReportService` per laporan (query agregat, eager loading, index pendukung).

**Menu**: Reports → daftar laporan.

> Pantau N+1 dan tambah index sesuai query nyata.

## 9. Penyesuaian Laporan Kajian v2.2
- Laporan **per cabang, unit, dan course**; **dashboard ringkas untuk pimpinan**; dibaca dari tabel ringkasan; ekspor Excel via queue `reports`.
- Cakupan data mengikuti peran: Admin Cabang → cabangnya; Admin Pusat → seluruh cabang kampus; Super Admin → konsolidasi (akses lintas cabang tercatat di audit).
- Halaman progress per kelas/rombongan **responsif**, ringkasan per mahasiswa tanpa tabel lebar.

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
