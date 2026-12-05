# M13: Onboarding Staff (Learning Path, Tenggat Relatif, Acknowledgement SOP)

**Status:** ❌ **Dibatalkan (23 Nov 2026)** — sistem dikhususkan untuk kampus Mediterranean Bali; onboarding staff tidak dikerjakan. Dokumen ini dipertahankan hanya sebagai arsip.

## 1. Tujuan
Alur onboarding khusus staff baru di empat unit (PT Las Olas Indonesia, E-Work Indonesia, MEDI GROUP, LSP Pariwisata Bali — **onboarding saja**, bukan sertifikasi) — bukan salinan modul kuliah (Laporan v2.2 §3.3).

## 2. Ruang Lingkup
- **Learning path** per unit/jabatan: kumpulan course/materi wajib berurutan; **penugasan otomatis** saat staff dibuat/diimpor (berdasarkan unit + jabatan).
- **Tenggat relatif** dari **tanggal mulai kerja** (mis. materi wajib H+7, evaluasi H+14, selesai penuh H+30); dihitung di backend.
- **Acknowledgement SOP/kebijakan**: tombol "Saya telah membaca dan memahami"; tercatat dengan **versi dokumen** dan waktu; tidak dapat dihapus (riwayat).
- **Checklist onboarding** per staff; status jelas.
- **Pengingat otomatis H-2** sebelum tenggat (queue `notifications`, email + in-app; M9); atasan dan HR menerima daftar staff terlambat.
- **Dashboard HR/atasan**: progress tim, daftar terlambat (baca saja untuk atasan).
- **Ditunda:** sign-off atasan (klarifikasi §5 `LAPORAN-V2.2.md`), bukti penyelesaian PDF.

## 3. Tabel (konseptual)
- `learning_paths(organization_id, name, unit/position target)`, `learning_path_items(path_id, course_id/material_id, position, due_offset_days, is_mandatory)`
- `path_assignments(user_id, path_id, starts_on, status)` — tenggat dihitung dari `staff_profiles.start_date` (kolom baru `start_date`)
- `policy_documents(version, ...)`, `acknowledgements(user_id, policy_document_id, version, acknowledged_at, ip)`
- `onboarding_checklist_items`, `onboarding_checklist_progress`

## 4. Permission
- `onboarding.manage` (Admin Unit/HR, Trainer), `onboarding.view_team` (Atasan, baca saja), `onboarding.acknowledge` (staff, diri sendiri).

## 5. Skenario Test Minimum
- [ ] Staff baru otomatis mendapat path sesuai unit & jabatan; unit lain tidak.
- [ ] Tenggat = tanggal mulai + offset (uji batas, akhir pekan/zona WITA).
- [ ] Acknowledgement mencatat versi dokumen; versi baru memerlukan konfirmasi ulang; riwayat lama tetap.
- [ ] Pengingat H-2 terkirim sekali per item; staff yang sudah selesai tidak diingatkan.
- [ ] Atasan hanya melihat timnya (baca saja); HR hanya unitnya; unit lain → 403/404.

## 6. Seeder
- `OnboardingSeeder`: satu path contoh per unit + satu SOP contoh; idempoten.

## 7. Keamanan
Data kepegawaian sensitif (gaji, dokumen pribadi) **tidak disimpan di LMS** (Laporan v2.2 §10.2). Anti-IDOR antar unit; audit acknowledgement.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
