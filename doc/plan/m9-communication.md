# M9 (Phase 9): Announcement & Notification

**Status:** 📋 Direncanakan

## 1. Tujuan
Komunikasi pembelajaran dan notifikasi dengan status baca.

## 2. Ruang Lingkup / Modul
- `Notification`: announcement global/course/class/training, notifikasi in-app, email (queue)

## 3. Tabel (konseptual — validasi relasi sebelum membuat migration)
- `announcements`
- `notifications` (Laravel database notifications)

## 4. Permission
- `announcement.*`

## 5. Skenario Test Minimum
- [ ] Notifikasi sesuai konteks & akses
- [ ] Read/unread tersimpan
- [ ] Email lewat queue, tanpa data sensitif
- [ ] Tanpa permission → 403; role lain → 403; data milik orang lain → 403/404

## 6. Seeder
- `AnnouncementSeeder`
- Idempoten (`updateOrCreate`), tanpa menghapus data, dipanggil dari `DatabaseSeeder`.

## 7. Keamanan
Lihat `doc/security/` — khususnya Anti-IDOR, validasi `FormRequest`, audit `activity_logs`, dan larangan hapus tanpa izin.

## 8. Detail Rancangan
**Aturan bisnis**
- Announcement scope: global, course, class, training; hanya muncul untuk audiens yang berhak.
- Notifikasi (database channel): assignment created/deadline, submission received, grade published, materi baru, announcement baru.
- Read/unread per pengguna; riwayat tersimpan.
- Email lewat queue (`QUEUE_CONNECTION=database`) dan hanya untuk kejadian penting; tanpa data sensitif di isi email.
- Instructor hanya membuat announcement di class yang dikelola.

**Kolom inti**: `announcements(scope,course_id null,class_id null,title,body,published_at,created_by)`, `notifications` (Laravel standar).

**Rute/halaman**: `/admin/announcements`, `/instructor/classes/{class}/announcements`, `/notifications` (+ `POST /notifications/{id}/read`).

**Service**: `AnnouncementService`, listener notifikasi per event modul lain.

**Menu**: Communication → Announcements; ikon lonceng di header.

> Reset password via email diaktifkan pada fase ini bila belum.

## 9. Penyesuaian Laporan Kajian v2.2
- Pengumuman **per kelas/cabang/unit** (cakupan mengikuti isolasi M2b); notifikasi in-app **dan email** (layanan email transaksional; SPF/DKIM/DMARC).
- **Pengingat otomatis H-2** sebelum tenggat (tugas dan quiz) lewat antrean `notifications`.
- Jadwal ujian bergelombang diumumkan per cabang.

> Acuan: `LAPORAN-V2.2.md` dan `doc/ops/`.

## Aturan Wajib Setiap Milestone
- **Jangan hapus apa pun tanpa izin tertulis pengguna** (berkas, record, tabel, database). Soft delete untuk data domain.
- **Data awal/uji hanya lewat Seeder idempoten; jangan memakai tinker.** Skema hanya lewat migration.
- Ikuti `AGENTS.md` dan `.agents/architecture/` (Clean Code, DRY, KISS, YAGNI, SOLID, CQS, anti arrow).
- Scaffold modul dengan `php artisan make:module {Nama}`; pakai `Services/`, `FormRequest`, `Policies/`, controller < 80 baris.
- Frontend: `<DataTable />`, `<RowActions />`, `{module}-form.tsx`, Base-UI (tanpa `asChild`). Halaman peserta **mobile-first** (`doc/ops/04-mobile-standards.md`).
- Setiap tabel data inti baru membawa **`organization_id` (+ `branch_id` bila relevan)**, global scope + Policy, dan **test akses negatif lintas cabang/unit** (setelah M2b).
- Selesai jika: test hijau, `pint --test`, `phpstan`, `tsc --noEmit` lulus, checklist `doc/security/04-SECURITY-CHECKLIST.md` bagian A terpenuhi.
